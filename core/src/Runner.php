<?php
namespace Mmi\TestKit;

use Mmi\TestKit\Hurl\HurlSuite;
use Mmi\TestKit\Knowledge\KnowledgeClient;
use Mmi\TestKit\Security\Redactor;

class Runner
{
	/**
	 * Exécute les suites d’un manifeste dans une transaction annulée.
	 *
	 * @param Manifest $manifest
	 * @param string   $dolibarrRoot
	 * @param string[] $subset
	 * @param bool     $keep Commit au lieu de rollback (debug uniquement)
	 * @param bool     $verbose
	 * @return array
	 */
	public function run(Manifest $manifest, $dolibarrRoot, $subset = array(), $keep = false, $verbose = false, array $options = array())
	{
		$phpConstraint = isset($options['php']) ? trim((string) $options['php']) : '';
		if ($phpConstraint === '' && isset($manifest->data['env']['php'])) {
			$phpConstraint = trim((string) $manifest->data['env']['php']);
		}
		if (!self::phpCompatible($phpConstraint, PHP_VERSION)) {
			throw new \RuntimeException(sprintf(
				'PHP CLI %s incompatible avec l\'environnement (php attendu : %s). Les suites chargent le code Dolibarr : les lancer avec un autre PHP que celui de l\'environnement donne des faux positifs. Relancer avec le PHP de l\'env (ex. php%s).',
				PHP_VERSION,
				$phpConstraint,
				$phpConstraint
			));
		}

		$knowledge = array(
			'view' => '',
			'refs' => array(),
			'commit' => '',
			'missing' => array(),
			'error' => '',
		);
		$knowledgeConfig = $manifest->knowledge();
		if (!empty($knowledgeConfig)) {
			try {
				$client = KnowledgeClient::fromManifest($knowledgeConfig);
				$view = $client->view(
					isset($knowledgeConfig['view']) ? (string) $knowledgeConfig['view'] : 'tests',
					isset($knowledgeConfig['filters']) && is_array($knowledgeConfig['filters']) ? $knowledgeConfig['filters'] : array()
				);
				$resolved = $client->resolveRefs(
					isset($knowledgeConfig['refs']) && is_array($knowledgeConfig['refs']) ? $knowledgeConfig['refs'] : array(),
					$view
				);
				$knowledge = array(
					'view' => $view['view'],
					'refs' => $resolved['refs'],
					'commit' => $view['commit'],
					'missing' => $resolved['missing'],
					'error' => '',
				);
				if (!empty($knowledgeConfig['required']) && !empty($knowledge['missing'])) {
					throw new \RuntimeException('Knowledge : références absentes : '.implode(', ', $knowledge['missing']));
				}
			} catch (\Throwable $e) {
				$knowledge['error'] = $e->getMessage();
				if (!empty($knowledgeConfig['required'])) {
					throw $e;
				}
			}
		}

		$ctx = Bootstrap::boot($dolibarrRoot);
		$ctx['manifest'] = $manifest->data;
		$ctx['env_url'] = self::envUrl($manifest, $options, isset($ctx['app_url']) ? (string) $ctx['app_url'] : '');
		$db = $ctx['db'];

		// Les fichiers générés (PDF, exports) sont partagés avec le serveur web.
		// Sans umask 002, un PDF créé en 644 empêche ensuite le web de le réécrire.
		umask(002);

		$db->begin();

		$suiteResults = array();
		$totalChecks = 0;
		$totalPassed = 0;
		$totalFailed = 0;
		$totalWarnings = 0;

		foreach ($manifest->suites() as $suite) {
			$id = isset($suite['id']) ? (string) $suite['id'] : '';
			if ($id === '') {
				continue;
			}
			if (!empty($subset) && !in_array($id, $subset, true)) {
				continue;
			}

			Interruption::suite($id);
			$test = new TestCase($id, $verbose);
			$class = self::suiteClass($suite);
			if ($class === '' || !class_exists($class)) {
				$test->fail($id, $class === '' && isset($suite['type'])
					? 'type de suite inconnu : '.$suite['type'].' (connus : hurl)'
					: 'classe de workflow introuvable : '.$class);
			} else {
				$test->etape($id);
				try {
					/** @var object $workflow */
					$workflow = new $class($ctx, $test, $suite);
					$workflow->run();
				} catch (\Throwable $e) {
					$test->fail($id, get_class($e).' : '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
				}
			}

			$summary = $test->summary();
			$suiteResults[] = $summary;
			$totalChecks += $summary['checks_count'];
			$totalPassed += $summary['passed'];
			$totalFailed += $summary['failed'];
			$totalWarnings += count($summary['warnings']);
		}

		if ($keep) {
			$db->commit();
		} else {
			$db->rollback();
		}

		$env = Environment::load($dolibarrRoot);
		$commit = isset($env['commit']) ? (string) $env['commit'] : '';
		$runId = isset($options['run_id']) && (string) $options['run_id'] !== ''
			? (string) $options['run_id']
			: date('Ymd-His').'-'.($commit !== '' ? substr($commit, 0, 7) : 'nocode').'-'.substr(uniqid('', true), -4);
		$task = isset($options['task']) && (string) $options['task'] !== '' ? (string) $options['task'] : 'RM0';
		$status = $totalFailed > 0 ? 'failed' : ($totalWarnings > 0 ? 'warning' : 'passed');

		return Redactor::redact(array(
			'schema' => 1,
			'run_id' => $runId,
			'task' => $task,
			'env' => self::envName($manifest, $options),
			'env_url' => isset($ctx['env_url']) ? (string) $ctx['env_url'] : '',   // RM3846 : l'adresse testée
			'plugin' => 'dolibarr',
			'status' => $status,
			'date' => date('c'),
			'site' => $manifest->site(),
			'php' => PHP_VERSION,
			'dolibarr_root' => $dolibarrRoot,
			'dolibarr_version' => isset($ctx['conf']->global->MAIN_VERSION_LAST_UPGRADE) ? $ctx['conf']->global->MAIN_VERSION_LAST_UPGRADE : '',
			'code' => $env,
			'kept' => (bool) $keep,
			'knowledge_commit' => isset($options['knowledge_commit']) && (string) $options['knowledge_commit'] !== ''
				? (string) $options['knowledge_commit']
				: (string) $knowledge['commit'],
			'knowledge' => $knowledge,
			'checks' => array(
				'total' => $totalChecks,
				'passed' => $totalPassed,
				'failed' => $totalFailed,
				'warnings' => $totalWarnings,
			),
			'suites' => $suiteResults,
			'summary' => array(
				'suites' => count($suiteResults),
				'checks' => $totalChecks,
				'passed' => $totalPassed,
				'failed' => $totalFailed,
				'warnings' => $totalWarnings,
				'ok' => ($totalFailed === 0),
			),
		));
	}

	/**
	 * La classe qui exécute une suite : `class:` (workflow PHP), ou l'adaptateur de son `type:` (RM3857).
	 *
	 * @param array $suite
	 * @return string '' si ni l'un ni l'autre
	 */
	public static function suiteClass(array $suite)
	{
		if (isset($suite['class']) && (string) $suite['class'] !== '') {
			return (string) $suite['class'];
		}
		$types = array('hurl' => HurlSuite::class);
		$type = isset($suite['type']) ? (string) $suite['type'] : '';
		return isset($types[$type]) ? $types[$type] : '';
	}

	/**
	 * L'URL de l'env testé (RM3846/RM3857) : celle que l'appelant donne (`--env-url`, ou l'URL du contrat d'env),
	 * sinon `env.url` du manifeste. Comme pour le nom (RM3837), un manifeste sert plusieurs recettes : les suites HTTP
	 * doivent viser l'env réellement testé. En dernier recours, l'URL que l'instance déclare (RM3860).
	 *
	 * @param Manifest $manifest
	 * @param array    $options
	 * @param string   $appUrl URL déclarée par l'application testée (Bootstrap : `app_url`)
	 * @return string sans « / » final, '' si inconnue
	 */
	public static function envUrl(Manifest $manifest, array $options = array(), $appUrl = '')
	{
		$url = isset($options['env_url']) ? trim((string) $options['env_url']) : '';
		if ($url === '' && isset($manifest->data['env']['url'])) {
			$url = trim((string) $manifest->data['env']['url']);
		}
		// RM3860 : dernier recours, l'URL que l'instance testée déclare elle-même ($dolibarr_main_url_root) — un
		// manifeste partagé entre recettes (coverage-lists.yml) n'en écrit pas, et pm-testkit ne transmet pas ENV_URL.
		if ($url === '') {
			$url = trim((string) $appUrl);
		}
		return rtrim($url, '/');
	}

	/**
	 * Le nom de l'env testé (RM3837) : celui que l'appelant donne (`--env`, ou le contrat d'env), sinon celui du
	 * manifeste. Un manifeste sert plusieurs envs (deux recettes de la même version) : sans ça, leurs historiques se
	 * mélangeaient sous le nom écrit en dur dans le manifeste.
	 *
	 * @param Manifest $manifest
	 * @param array    $options
	 * @return string
	 */
	public static function envName(Manifest $manifest, array $options = array())
	{
		$env = isset($options['env']) ? trim((string) $options['env']) : '';
		return $env !== '' ? $env : $manifest->envName();
	}

	/**
	 * Vrai si la version PHP courante satisfait la contrainte de l'environnement.
	 *
	 * Le code Dolibarr est chargé en CLI par les suites : le lancer avec un autre PHP que celui de
	 * l'environnement produit des faux positifs (ex. pdf_sponge::round(string) dès PHP 8.1) que rien
	 * ne distingue ensuite d'une vraie régression. La contrainte est déclarée dans le contrat d'env
	 * ou dans le manifeste (`env.php`).
	 *
	 * @param string $constraint version simple (« 7.4 ») ou plage (« >=7.4 <8.2 », « ^8.1 »)
	 * @param string $version    version observée (PHP_VERSION par défaut)
	 * @return bool
	 */
	public static function phpCompatible($constraint, $version = PHP_VERSION)
	{
		$constraint = trim((string) $constraint);
		if ($constraint === '') {
			return true;
		}
		$version = (string) $version;

		if (preg_match('/[<>=^~!]/', $constraint)) {
			foreach (preg_split('/[\s,]+/', $constraint) as $clause) {
				if ($clause === '') {
					continue;
				}
				if (preg_match('/^\^(\d+)(?:\.(\d+))?/', $clause, $m)) {
					$min = $m[1].'.'.(isset($m[2]) ? $m[2] : '0');
					$max = ((int) $m[1] + 1).'.0';
					if (version_compare($version, $min, '<') || version_compare($version, $max, '>=')) {
						return false;
					}
				} elseif (preg_match('/^~(\d+)(?:\.(\d+))?/', $clause, $m)) {
					$min = $m[1].'.'.(isset($m[2]) ? $m[2] : '0');
					$max = $m[1].'.'.((int) (isset($m[2]) ? $m[2] : 0) + 1);
					if (version_compare($version, $min, '<') || version_compare($version, $max, '>=')) {
						return false;
					}
				} elseif (preg_match('/^(>=|<=|>|<|==|!=|=)\s*(\d+(?:\.\d+)*)/', $clause, $m)) {
					if (!version_compare($version, $m[2], $m[1] === '=' ? '==' : $m[1])) {
						return false;
					}
				} else {
					return false;
				}
			}
			return true;
		}

		$want = explode('.', $constraint);
		$have = explode('.', $version);
		foreach ($want as $i => $seg) {
			if (!isset($have[$i]) || $have[$i] !== $seg) {
				return false;
			}
		}
		return true;
	}
}
