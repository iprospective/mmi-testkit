<?php
namespace Mmi\TestKit\Hurl;

/**
 * Pont vers Hurl (https://hurl.dev) : lance `hurl --test` sur une liste de fichiers et lit son rapport JSON (RM3857).
 *
 * TestKit ne réimplémente pas Hurl : il construit la ligne de commande, passe les variables et les secrets, puis
 * traduit le rapport en un résultat par fichier. Un fichier `.hurl` est un scénario : il passe si toutes ses requêtes
 * et assertions passent, il échoue sinon, avec le premier message d'erreur de Hurl.
 *
 * Les secrets ne passent JAMAIS sur la ligne de commande (visible dans `ps`) : ils vont dans l'environnement du
 * processus (`HURL_SECRET_<nom>`), et Hurl les masque dans ses sorties et ses rapports.
 */
class HurlRunner
{
	/** @var string */
	private $binary;

	/**
	 * @param string $binary chemin de hurl ; défaut : MMI_TEST_HURL_BIN, sinon `hurl` cherché dans le PATH
	 */
	public function __construct($binary = '')
	{
		$this->binary = $binary !== '' ? (string) $binary : self::locate();
	}

	/**
	 * @return string le binaire retenu, '' si introuvable
	 */
	public function binary()
	{
		return $this->binary;
	}

	/**
	 * Cherche hurl : MMI_TEST_HURL_BIN, le PATH, puis ~/.local/bin (installation utilisateur sans root).
	 *
	 * @return string
	 */
	public static function locate()
	{
		$env = (string) getenv('MMI_TEST_HURL_BIN');
		if ($env !== '') {
			return is_executable($env) ? $env : '';
		}
		$dirs = array_filter(explode(PATH_SEPARATOR, (string) getenv('PATH')));
		$home = (string) getenv('HOME');
		if ($home !== '') {
			$dirs[] = $home.'/.local/bin';
		}
		foreach ($dirs as $dir) {
			$candidate = rtrim($dir, '/').'/hurl';
			if (is_file($candidate) && is_executable($candidate)) {
				return $candidate;
			}
		}
		return '';
	}

	/**
	 * @return string version de hurl (« 8.1.0 »), '' si indisponible
	 */
	public function version()
	{
		if ($this->binary === '') {
			return '';
		}
		$run = self::exec(array($this->binary, '--version'), array(), 30);
		return preg_match('/^hurl\s+(\S+)/', $run['stdout'], $m) ? $m[1] : '';
	}

	/**
	 * Développe une liste de fichiers ou de dossiers en fichiers `.hurl`, triés, sans doublon.
	 *
	 * @param string[] $paths   chemins absolus
	 * @param string[] $exclude motifs fnmatch appliqués au chemin (ex. `* /10_*.hurl`, `* /api/*`)
	 * @param string[] $include si non vide, seuls les fichiers qui correspondent à l'un de ces motifs sont gardés
	 * @return array{files: string[], missing: string[]}
	 */
	public static function expand(array $paths, array $exclude = array(), array $include = array())
	{
		$files = array();
		$missing = array();
		foreach ($paths as $path) {
			$path = (string) $path;
			if (is_dir($path)) {
				$it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
				$found = array();
				foreach ($it as $file) {
					if ($file->isFile() && substr($file->getFilename(), -5) === '.hurl') {
						$found[] = $file->getPathname();
					}
				}
				sort($found);
				$files = array_merge($files, $found);
			} elseif (is_file($path)) {
				$files[] = $path;
			} else {
				$missing[] = $path;
			}
		}
		$kept = array();
		foreach (array_unique($files) as $file) {
			if ($include) {
				$in = false;
				foreach ($include as $pattern) {
					$in = $in || fnmatch((string) $pattern, $file);
				}
				if (!$in) {
					continue;
				}
			}
			foreach ($exclude as $pattern) {
				if (fnmatch((string) $pattern, $file)) {
					continue 2;
				}
			}
			$kept[] = $file;
		}
		return array('files' => $kept, 'missing' => $missing);
	}

	/**
	 * Joue des fichiers `.hurl` en mode test.
	 *
	 * Options : jobs (int, défaut 1 — des scénarios qui écrivent ne doivent pas se croiser), insecure (bool),
	 * location (bool, suivre les redirections), cookie (fichier lu), cookie_jar (fichier écrit), resolve (string[]
	 * `hôte:port:adresse`), max_time (secondes par requête), root (préfixe retiré des noms de fichiers).
	 *
	 * @param string[]              $files
	 * @param array<string, string> $variables
	 * @param array<string, string> $secrets
	 * @param array                 $options
	 * @return array{code: int, files: array, stderr: string, requests: int, duration_ms: int, error: string}
	 */
	public function run(array $files, array $variables = array(), array $secrets = array(), array $options = array())
	{
		$result = array('code' => -1, 'files' => array(), 'stderr' => '', 'requests' => 0, 'duration_ms' => 0, 'error' => '');
		if ($this->binary === '') {
			$result['error'] = 'hurl introuvable (PATH, ~/.local/bin ou MMI_TEST_HURL_BIN)';
			return $result;
		}
		if (!$files) {
			$result['error'] = 'aucun fichier .hurl à jouer';
			return $result;
		}

		$work = self::tempDir();
		$cmd = $this->command($files, $variables, $work.'/report', $options);
		$env = array();
		foreach ($secrets as $name => $value) {
			$env['HURL_SECRET_'.$name] = (string) $value;
		}
		$start = microtime(true);
		$run = self::exec($cmd, $env, isset($options['timeout']) ? (int) $options['timeout'] : 0);
		$result['duration_ms'] = (int) round((microtime(true) - $start) * 1000);
		$result['code'] = $run['code'];
		$result['stderr'] = $run['stderr'];

		$reportFile = $work.'/report/report.json';
		$report = is_file($reportFile) ? json_decode((string) file_get_contents($reportFile), true) : null;
		self::removeDir($work);   // le rapport stocke les corps de réponse : rien ne doit rester sur disque

		$root = isset($options['root']) ? (string) $options['root'] : '';
		$result['files'] = self::parse(is_array($report) ? $report : array(), $files, $run['stderr'], $run['code'], $root);
		foreach ($result['files'] as $file) {
			$result['requests'] += $file['requests'];
		}
		if ($run['code'] === 1 && !is_array($report)) {
			$result['error'] = 'hurl a refusé les fichiers (syntaxe ou option) : '.self::tail($run['stderr'], 6);
		}
		return $result;
	}

	/**
	 * Ligne de commande hurl (tableau d'arguments : pas de shell, pas d'échappement).
	 *
	 * @param string[] $files
	 * @param array    $variables
	 * @param string   $reportDir
	 * @param array    $options
	 * @return string[]
	 */
	public function command(array $files, array $variables, $reportDir, array $options = array())
	{
		$cmd = array($this->binary, '--test', '--no-color', '--report-json', $reportDir);
		$cmd[] = '--jobs';
		$cmd[] = (string) max(1, isset($options['jobs']) ? (int) $options['jobs'] : 1);
		if (!empty($options['insecure'])) {
			$cmd[] = '--insecure';
		}
		if (!empty($options['location'])) {
			$cmd[] = '--location';
		}
		if (!empty($options['cookie'])) {
			$cmd[] = '--cookie';
			$cmd[] = (string) $options['cookie'];
		}
		if (!empty($options['cookie_jar'])) {
			$cmd[] = '--cookie-jar';
			$cmd[] = (string) $options['cookie_jar'];
		}
		if (!empty($options['max_time'])) {
			$cmd[] = '--max-time';
			$cmd[] = (string) (int) $options['max_time'];
		}
		if (!empty($options['resolve']) && is_array($options['resolve'])) {
			foreach ($options['resolve'] as $resolve) {
				$cmd[] = '--resolve';
				$cmd[] = (string) $resolve;
			}
		}
		foreach ($variables as $name => $value) {
			$cmd[] = '--variable';
			$cmd[] = $name.'='.(is_bool($value) ? ($value ? 'true' : 'false') : (string) $value);
		}
		foreach ($files as $file) {
			$cmd[] = (string) $file;
		}
		return $cmd;
	}

	/**
	 * Traduit le rapport JSON de Hurl en un résultat par fichier demandé. Un fichier absent du rapport (hurl arrêté
	 * avant, erreur de syntaxe) est un échec, jamais un succès silencieux.
	 *
	 * @param array    $report  contenu de report.json
	 * @param string[] $files   fichiers demandés
	 * @param string   $stderr
	 * @param int      $code    code de sortie de hurl
	 * @param string   $root    préfixe retiré des noms affichés
	 * @return array<int, array{file: string, ok: bool, requests: int, time_ms: int, error: string}>
	 */
	public static function parse(array $report, array $files, $stderr, $code, $root = '')
	{
		$byFile = array();
		foreach ($report as $entry) {
			if (is_array($entry) && isset($entry['filename'])) {
				$byFile[self::norm((string) $entry['filename'])] = $entry;
			}
		}
		$out = array();
		foreach ($files as $file) {
			$label = self::label($file, $root);
			$entry = isset($byFile[self::norm($file)]) ? $byFile[self::norm($file)] : null;
			if ($entry === null) {
				$out[] = array(
					'file' => $label,
					'ok' => false,
					'requests' => 0,
					'time_ms' => 0,
					'error' => self::stderrFor($file, $stderr) ?: 'absent du rapport hurl (code '.$code.')',
				);
				continue;
			}
			$entries = isset($entry['entries']) && is_array($entry['entries']) ? $entry['entries'] : array();
			$ok = !empty($entry['success']);
			$error = '';
			if (!$ok) {
				foreach ($entries as $e) {
					foreach (isset($e['asserts']) && is_array($e['asserts']) ? $e['asserts'] : array() as $assert) {
						if (empty($assert['success'])) {
							$error = self::firstLines(isset($assert['message']) ? (string) $assert['message'] : '', 8);
							if ($error === '') {
								$error = 'assertion en échec ligne '.(isset($assert['line']) ? (int) $assert['line'] : 0);
							}
							break 2;
						}
					}
				}
				if ($error === '') {
					// erreur d'exécution (hôte injoignable, délai…) : le message n'est que sur stderr
					$error = self::stderrFor($file, $stderr) ?: 'échec sans message (code '.$code.')';
				}
			}
			$out[] = array(
				'file' => $label,
				'ok' => $ok,
				'requests' => count($entries),
				'time_ms' => isset($entry['time']) ? (int) $entry['time'] : 0,
				'error' => $error,
			);
		}
		return $out;
	}

	/**
	 * Les lignes de stderr qui concernent un fichier : le bloc `error: …` qui le cite.
	 *
	 * @param string $file
	 * @param string $stderr
	 * @return string
	 */
	private static function stderrFor($file, $stderr)
	{
		$blocks = preg_split('/\n(?=error: )/', "\n".(string) $stderr);
		$name = basename($file);
		foreach ($blocks as $block) {
			$block = trim($block);
			if (strpos($block, 'error: ') === 0 && (strpos($block, $file) !== false || strpos($block, $name.':') !== false)) {
				return self::firstLines($block, 8);
			}
		}
		return '';
	}

	private static function firstLines($text, $n)
	{
		$lines = explode("\n", trim((string) $text));
		return implode("\n", array_slice($lines, 0, $n));
	}

	private static function tail($text, $n)
	{
		$lines = explode("\n", trim((string) $text));
		return implode("\n", array_slice($lines, -$n));
	}

	private static function norm($path)
	{
		$real = realpath($path);
		return $real !== false ? $real : $path;
	}

	private static function label($file, $root)
	{
		$root = rtrim((string) $root, '/');
		if ($root !== '' && strpos($file, $root.'/') === 0) {
			return substr($file, strlen($root) + 1);
		}
		return $file;
	}

	/**
	 * Exécute une commande sans shell, avec un environnement complété, et rend code, stdout et stderr.
	 *
	 * @param string[] $cmd
	 * @param array    $env     variables ajoutées à l'environnement courant
	 * @param int      $timeout secondes, 0 = sans limite
	 * @return array{code: int, stdout: string, stderr: string}
	 */
	public static function exec(array $cmd, array $env = array(), $timeout = 0)
	{
		$base = getenv();
		$base = is_array($base) ? $base : array();
		$work = self::tempDir();
		$spec = array(
			0 => array('file', '/dev/null', 'r'),
			1 => array('file', $work.'/out', 'w'),
			2 => array('file', $work.'/err', 'w'),
		);
		$proc = proc_open($cmd, $spec, $pipes, null, array_merge($base, $env));
		if (!is_resource($proc)) {
			self::removeDir($work);
			return array('code' => -1, 'stdout' => '', 'stderr' => 'lancement impossible : '.$cmd[0]);
		}
		$code = -1;
		$deadline = $timeout > 0 ? microtime(true) + $timeout : 0;
		while (true) {
			$status = proc_get_status($proc);
			if (!$status['running']) {
				$code = (int) $status['exitcode'];
				break;
			}
			if ($deadline && microtime(true) > $deadline) {
				proc_terminate($proc, 9);
				$code = 124;
				break;
			}
			usleep(50000);
		}
		proc_close($proc);
		$out = (string) @file_get_contents($work.'/out');
		$err = (string) @file_get_contents($work.'/err');
		if ($code === 124) {
			$err .= "\nerror: délai dépassé (".$timeout.' s)';
		}
		self::removeDir($work);
		return array('code' => $code, 'stdout' => $out, 'stderr' => $err);
	}

	/**
	 * @return string
	 */
	public static function tempDir()
	{
		$dir = sys_get_temp_dir().'/mmi-testkit-hurl-'.getmypid().'-'.bin2hex(random_bytes(4));
		mkdir($dir, 0700, true);
		return $dir;
	}

	/**
	 * @param string $dir
	 * @return void
	 */
	public static function removeDir($dir)
	{
		if (!is_dir($dir)) {
			return;
		}
		$it = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ($it as $file) {
			$file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
		}
		@rmdir($dir);
	}
}
