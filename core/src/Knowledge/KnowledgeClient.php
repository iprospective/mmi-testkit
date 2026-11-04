<?php
namespace Mmi\TestKit\Knowledge;

/**
 * Lecture read-only de Knowledge (BK) par TestKit.
 *
 * Le manifeste peut déclarer :
 *
 *   knowledge:
 *     view: tests
 *     refs: [tool:dolibarr, recipe:dolibarr/sales-chain]
 *     required: true
 *     lock: "a31a096"
 *
 * Sources supportées : CLI `mmi-kb`, API HTTP `/views/<view>` ou snapshot JSON.
 * BK reste read-only : aucun appel d’écriture.
 */
class KnowledgeClient
{
	/** @var array */
	private $config;

	public function __construct(array $config = array())
	{
		$this->config = $config;
	}

	/**
	 * Construit le client depuis le bloc `knowledge` du manifeste et l’environnement.
	 *
	 * @param array $manifestKnowledge
	 * @return self
	 */
	public static function fromManifest(array $manifestKnowledge = array())
	{
		$config = $manifestKnowledge;
		foreach (array('url', 'cli', 'root', 'snapshot', 'user', 'password') as $key) {
			$env = 'MMI_KB_'.strtoupper($key);
			if (empty($config[$key]) && getenv($env)) {
				$config[$key] = getenv($env);
			}
		}
		if (empty($config['cli']) && empty($config['url']) && empty($config['snapshot'])) {
			$config['cli'] = 'mmi-kb';
		}
		return new self($config);
	}

	/**
	 * @return bool
	 */
	public function configured()
	{
		return !empty($this->config);
	}

	/**
	 * Lit une vue BK.
	 *
	 * @param string $view
	 * @param array  $filters
	 * @return array{commit: string, view: string, items: array}
	 */
	public function view($view, array $filters = array())
	{
		if (!empty($this->config['snapshot'])) {
			return $this->viewFromSnapshot($view, $filters);
		}
		if (!empty($this->config['url'])) {
			return $this->viewFromUrl($view, $filters);
		}
		return $this->viewFromCli($view, $filters);
	}

	/**
	 * Vérifie les références déclarées.
	 *
	 * Les items de la vue sont la source de vérité ; une référence absente est
	 * signalée dans `missing`, sans être inventée.
	 *
	 * @param array  $refs
	 * @param array  $view
	 * @return array{refs: array, missing: array}
	 */
	public function resolveRefs(array $refs, array $view)
	{
		$ids = array();
		foreach (isset($view['items']) && is_array($view['items']) ? $view['items'] : array() as $item) {
			if (isset($item['id'])) {
				$ids[(string) $item['id']] = true;
			}
		}
		$missing = array();
		foreach ($refs as $ref) {
			// Les refs `tool:` et `component:` sont des critères de sélection, pas
			// nécessairement des items de la vue `tests`.
			$prefix = strstr((string) $ref, ':', true);
			if (in_array($prefix, array('tool', 'component', 'version'), true)) {
				continue;
			}
			if (!isset($ids[(string) $ref])) {
				$missing[] = (string) $ref;
			}
		}
		return array('refs' => array_values($refs), 'missing' => $missing);
	}

	private function viewFromSnapshot($view, array $filters)
	{
		$file = $this->config['snapshot'];
		if (!is_file($file)) {
			throw new \RuntimeException('Snapshot Knowledge introuvable : '.$file);
		}
		$data = json_decode((string) file_get_contents($file), true);
		if (!is_array($data)) {
			throw new \RuntimeException('Snapshot Knowledge invalide : '.$file);
		}
		// Snapshot d’une vue unique, ou mapping {view: payload}.
		if (isset($data['items']) && (!isset($data['view']) || $data['view'] === $view)) {
			return array(
				'commit' => isset($data['knowledge_commit']) ? (string) $data['knowledge_commit'] : '',
				'view' => $view,
				'items' => $data['items'],
			);
		}
		if (isset($data[$view]) && is_array($data[$view])) {
			$payload = $data[$view];
			return array(
				'commit' => isset($payload['knowledge_commit']) ? (string) $payload['knowledge_commit'] : '',
				'view' => $view,
				'items' => isset($payload['items']) ? $payload['items'] : array(),
			);
		}
		throw new \RuntimeException('Snapshot Knowledge sans vue '.$view);
	}

	private function viewFromUrl($view, array $filters)
	{
		$base = rtrim((string) $this->config['url'], '/');
		$query = http_build_query(array_filter($filters, function ($v) {
			return $v !== '' && $v !== null;
		}));
		$url = $base.'/views/'.rawurlencode($view).($query !== '' ? '?'.$query : '');
		$headers = array('Accept: application/json');
		if (!empty($this->config['user']) || !empty($this->config['password'])) {
			$headers[] = 'Authorization: Basic '.base64_encode((string) $this->config['user'].':'.(string) $this->config['password']);
		}
		$ctx = stream_context_create(array('http' => array(
			'timeout' => 15,
			'ignore_errors' => true,
			'header' => implode("\r\n", $headers),
		)));
		$raw = @file_get_contents($url, false, $ctx);
		if ($raw === false) {
			throw new \RuntimeException('Knowledge inaccessible : '.$url);
		}
		$data = json_decode($raw, true);
		if (!is_array($data)) {
			throw new \RuntimeException('Réponse Knowledge invalide : '.$url);
		}
		return array(
			'commit' => isset($data['knowledge_commit']) ? (string) $data['knowledge_commit'] : '',
			'view' => $view,
			'items' => isset($data['items']) ? $data['items'] : array(),
		);
	}

	private function viewFromCli($view, array $filters)
	{
		$cli = (string) $this->config['cli'];
		$args = array();
		if (!empty($this->config['root'])) {
			$args[] = '--root';
			$args[] = (string) $this->config['root'];
		}
		$args[] = 'view';
		$args[] = $view;
		foreach (array('tool', 'version', 'component', 'php') as $key) {
			if (!empty($filters[$key])) {
				$args[] = '--'.$key;
				$args[] = (string) $filters[$key];
			}
		}
		$args[] = '--format';
		$args[] = 'json';
		$cmd = escapeshellarg($cli);
		foreach ($args as $arg) {
			$cmd .= ' '.escapeshellarg($arg);
		}
		$raw = @shell_exec($cmd.' 2>/dev/null');
		if (!is_string($raw) || trim($raw) === '') {
			throw new \RuntimeException('Knowledge CLI indisponible ou vue vide : '.$cmd);
		}
		$data = json_decode($raw, true);
		if (!is_array($data)) {
			throw new \RuntimeException('Réponse Knowledge CLI invalide');
		}
		return array(
			'commit' => isset($data['knowledge_commit']) ? (string) $data['knowledge_commit'] : '',
			'view' => $view,
			'items' => isset($data['items']) ? $data['items'] : array(),
		);
	}
}
