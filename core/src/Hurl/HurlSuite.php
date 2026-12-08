<?php
namespace Mmi\TestKit\Hurl;

use Mmi\TestKit\TestCase;

/**
 * Suite de manifeste de type `hurl` (RM3857) : des scénarios `.hurl` joués contre l'env testé, comptés dans le
 * verdict comme les workflows PHP — un fichier = un contrôle.
 *
 * Manifeste :
 *   - id: http_security
 *     type: hurl
 *     files: [plugins/dolibarr/hurl/security]   # fichiers ou dossiers ; relatifs à la racine TestKit
 *     include: ["*\/00*.hurl"]                   # ne garder que ces motifs fnmatch (optionnel)
 *     exclude: ["*\/api/*"]                       # motifs fnmatch sur le chemin (optionnel)
 *     setup: plugins/dolibarr/hurl/login.hurl   # joué d'abord : il pose le cookie de session des suivants
 *     variables: { lang: fr_FR }                # variables Hurl en plus de celles fournies par TestKit
 *     credentials: true                         # défaut : le compte de recette est requis
 *     jobs: 1  insecure: false  location: false  max_time: 30  timeout: 600  optional: false
 *     resolve: ["recette.example:80:127.0.0.1"]   # ou MMI_TEST_HURL_RESOLVE (liste séparée par des virgules)
 *
 * Variables fournies par TestKit :
 *   base_url  URL de l'env testé (contrat d'env / --env-url / env.url du manifeste), sans « / » final
 *   host      la même sans le schéma (« recette.example/sous-dossier ») — pour les scénarios écrits en http://{{…}}
 *   user      MMI_TEST_HTTP_USER
 *   password  MMI_TEST_HTTP_PASSWORD, passé en SECRET : jamais sur la ligne de commande, masqué par Hurl
 * Dans `files`, `setup`, `exclude` et les valeurs de `variables` : {testkit} (racine TestKit), {docroot} (racine web
 * de l'application testée), {base_url}, {host}, {user}, {app_version} (version de l'application testée) et {app_major}
 * (sa version majeure : « 25 ») — RM3860 : `files: [plugins/dolibarr/coverage/{app_major}/hurl]` joue les scénarios
 * générés pour la version testée, et elle seule.
 *
 * Mode hybride : un workflow PHP construit la suite et appelle `run($variables)` avec les ids de ses fixtures, puis
 * vérifie l'état final en base. Voir plugins/dolibarr/workflows/HurlOrder.php.
 *
 * Aucun faux vert : hurl absent ou fichier introuvable = échec ; compte de recette absent = avertissement et suite
 * non jouée ; `optional: true` change « aucun scénario trouvé » en avertissement (scénarios livrés par une version
 * de l'application plus récente que celle testée).
 */
class HurlSuite
{
	/** @var array */
	private $ctx;
	/** @var TestCase */
	private $test;
	/** @var array */
	private $suite;
	/** @var HurlRunner */
	private $runner;

	public function __construct($ctx, TestCase $test, $suite = array(), $runner = null)
	{
		$this->ctx = is_array($ctx) ? $ctx : array();
		$this->test = $test;
		$this->suite = is_array($suite) ? $suite : array();
		$this->runner = $runner instanceof HurlRunner ? $runner : new HurlRunner();
	}

	/**
	 * L'URL de l'env testé : celle que le Runner a résolue (contrat, --env-url), sinon env.url du manifeste.
	 *
	 * @param array $ctx
	 * @return string
	 */
	public static function envUrl(array $ctx)
	{
		if (!empty($ctx['env_url'])) {
			return rtrim((string) $ctx['env_url'], '/');
		}
		if (isset($ctx['manifest']['env']['url'])) {
			return rtrim((string) $ctx['manifest']['env']['url'], '/');
		}
		return '';
	}

	/**
	 * Joue la suite et enregistre un contrôle par fichier dans le TestCase.
	 *
	 * @param array<string, string> $extra variables ajoutées (mode hybride : ids des fixtures PHP)
	 * @return array résultats par fichier (cf. HurlRunner::parse), vide si la suite n'a pas été jouée
	 */
	public function run(array $extra = array())
	{
		$t = $this->test;
		$url = self::envUrl($this->ctx);
		if ($url === '') {
			$t->fail('URL de l\'env', 'ni contrat d\'env, ni --env-url, ni env.url dans le manifeste');
			return array();
		}
		$user = (string) getenv('MMI_TEST_HTTP_USER');
		$pass = (string) getenv('MMI_TEST_HTTP_PASSWORD');
		$needCredentials = !array_key_exists('credentials', $this->suite) || !empty($this->suite['credentials']);
		if ($needCredentials && ($user === '' || $pass === '')) {
			$t->warn('Hurl ignoré', 'MMI_TEST_HTTP_USER / MMI_TEST_HTTP_PASSWORD non définis');
			return array();
		}
		if ($this->runner->binary() === '') {
			$t->fail('hurl', 'hurl introuvable (PATH, ~/.local/bin ou MMI_TEST_HURL_BIN) : la suite ne peut pas être jouée');
			return array();
		}

		$subst = array(
			'{testkit}' => self::testkitRoot(),
			'{docroot}' => isset($this->ctx['root']) ? rtrim((string) $this->ctx['root'], '/') : '',
			'{base_url}' => $url,
			'{host}' => preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $url),
			'{user}' => $user,
			'{app_version}' => self::appVersion($this->ctx),
			'{app_major}' => self::appMajor(self::appVersion($this->ctx)),
		);

		$variables = array('base_url' => $url, 'host' => $subst['{host}'], 'user' => $user);
		foreach ($this->listOf('variables', true) as $name => $value) {
			if (!preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/', (string) $name)) {
				$t->fail('variable', 'nom de variable refusé : '.$name);
				return array();
			}
			$variables[$name] = strtr((string) $value, $subst);
		}
		foreach ($extra as $name => $value) {
			$variables[(string) $name] = (string) $value;
		}
		$secrets = $pass !== '' ? array('password' => $pass) : array();

		$paths = array();
		foreach ($this->listOf('files') as $path) {
			$paths[] = $this->path(strtr((string) $path, $subst));
		}
		$exclude = array();
		foreach ($this->listOf('exclude') as $pattern) {
			$exclude[] = strtr((string) $pattern, $subst);
		}
		$include = array();
		foreach ($this->listOf('include') as $pattern) {
			$include[] = strtr((string) $pattern, $subst);
		}
		$setup = isset($this->suite['setup']) && (string) $this->suite['setup'] !== ''
			? $this->path(strtr((string) $this->suite['setup'], $subst))
			: '';
		if ($setup !== '') {
			$exclude[] = $setup;
		}

		$expanded = HurlRunner::expand($paths, $exclude, $include);
		$optional = !empty($this->suite['optional']);
		foreach ($expanded['missing'] as $missing) {
			if ($optional) {
				$t->warn('scénarios absents', $this->label($missing).' : absent de la version testée');
			} else {
				$t->fail('scénarios', 'introuvable : '.$this->label($missing));
			}
		}
		if (!$expanded['files']) {
			if (!$expanded['missing']) {
				$optional ? $t->warn('scénarios absents', 'aucun fichier .hurl') : $t->fail('scénarios', 'aucun fichier .hurl');
			}
			return array();
		}

		$options = array(
			'jobs' => isset($this->suite['jobs']) ? (int) $this->suite['jobs'] : 1,
			'insecure' => !empty($this->suite['insecure']),
			'location' => !empty($this->suite['location']),
			'max_time' => isset($this->suite['max_time']) ? (int) $this->suite['max_time'] : 0,
			'timeout' => isset($this->suite['timeout']) ? (int) $this->suite['timeout'] : 0,
			// MMI_TEST_HURL_RESOLVE=« hôte:port:adresse,… » : viser un vhost local sans DNS (conteneur de recette)
			'resolve' => array_merge($this->listOf('resolve'), array_filter(array_map('trim', explode(',', (string) getenv('MMI_TEST_HURL_RESOLVE'))))),
			'root' => $this->rootFor($expanded['files']),
		);

		$jar = '';
		if ($setup !== '') {
			if (!is_file($setup)) {
				$t->fail('setup', 'introuvable : '.$this->label($setup));
				return array();
			}
			$jar = HurlRunner::tempDir();
			$t->etape('hurl setup '.$this->label($setup));
			$res = $this->runner->run(array($setup), $variables, $secrets, array_merge($options, array('cookie_jar' => $jar.'/cookies', 'root' => dirname($setup))));
			$ok = $res['files'] && $res['files'][0]['ok'];
			if (!$ok) {
				$t->fail('setup '.basename($setup), $res['error'] !== '' ? $res['error'] : ($res['files'] ? $res['files'][0]['error'] : 'échec'));
				HurlRunner::removeDir($jar);
				return array();
			}
			$t->ok('setup '.basename($setup), true);
			$options['cookie'] = $jar.'/cookies';
		}

		$t->etape('hurl : '.count($expanded['files']).' scénario(s) sur '.$url);
		$res = $this->runner->run($expanded['files'], $variables, $secrets, $options);
		if ($jar !== '') {
			HurlRunner::removeDir($jar);
		}
		if ($res['error'] !== '') {
			$t->fail('hurl', $res['error']);
		}
		foreach ($res['files'] as $file) {
			if ($file['ok']) {
				$t->ok($file['file'], true);
			} else {
				$t->fail($file['file'], $file['error']);
			}
		}
		$t->meta['hurl'] = array(
			'version' => $this->runner->version(),
			'url' => $url,
			'files' => count($res['files']),
			'requests' => $res['requests'],
			'duration_ms' => $res['duration_ms'],
			'exit_code' => $res['code'],
		);
		return $res['files'];
	}

	/**
	 * @param string $key
	 * @param bool   $assoc
	 * @return array
	 */
	private function listOf($key, $assoc = false)
	{
		if (!isset($this->suite[$key]) || $this->suite[$key] === '' || $this->suite[$key] === null) {
			return array();
		}
		$value = $this->suite[$key];
		if (!is_array($value)) {
			return $assoc ? array() : array($value);
		}
		return $value;
	}

	/**
	 * Chemin absolu : relatif = relatif à la racine TestKit.
	 *
	 * @param string $path
	 * @return string
	 */
	private function path($path)
	{
		if ($path === '' || $path[0] === '/') {
			return self::clean($path);
		}
		return self::clean(self::testkitRoot().'/'.$path);
	}

	/**
	 * Normalise « a/b/../c » sans exiger que le chemin existe (realpath rendrait false).
	 *
	 * @param string $path
	 * @return string
	 */
	private static function clean($path)
	{
		$real = realpath($path);
		if ($real !== false) {
			return $real;
		}
		$parts = array();
		foreach (explode('/', $path) as $part) {
			if ($part === '' || $part === '.') {
				continue;
			}
			if ($part === '..') {
				array_pop($parts);
				continue;
			}
			$parts[] = $part;
		}
		return '/'.implode('/', $parts);
	}

	/**
	 * Préfixe commun des fichiers joués : les contrôles portent des noms courts et stables (« security/login.hurl »).
	 *
	 * @param string[] $files
	 * @return string
	 */
	private function rootFor(array $files)
	{
		$dirs = array();
		foreach ($this->listOf('files') as $path) {
			$abs = $this->path(strtr((string) $path, array(
				'{testkit}' => self::testkitRoot(),
				'{docroot}' => isset($this->ctx['root']) ? rtrim((string) $this->ctx['root'], '/') : '',
				'{app_version}' => self::appVersion($this->ctx),
				'{app_major}' => self::appMajor(self::appVersion($this->ctx)),
			)));
			$dirs[] = is_dir($abs) ? $abs : dirname($abs);
		}
		if (count($dirs) === 1) {
			return $dirs[0];
		}
		$common = dirname($files[0]);
		foreach ($files as $file) {
			while ($common !== '/' && strpos($file, $common.'/') !== 0) {
				$common = dirname($common);
			}
		}
		return $common;
	}

	/**
	 * Version de l'application testée : `app_version` du contexte, sinon la constante DOL_VERSION de l'application chargée
	 * par le Runner (RM3860).
	 *
	 * @param array $ctx
	 * @return string
	 */
	public static function appVersion(array $ctx)
	{
		if (isset($ctx['app_version']) && (string) $ctx['app_version'] !== '') {
			return (string) $ctx['app_version'];
		}
		return defined('DOL_VERSION') ? (string) constant('DOL_VERSION') : '';
	}

	/**
	 * Version majeure : « 25.0.0-beta » → « 25 » ; vide si la version est inconnue.
	 *
	 * @param string $version
	 * @return string
	 */
	public static function appMajor($version)
	{
		return preg_match('/^(\d+)/', (string) $version, $m) ? $m[1] : '';
	}

	private function label($path)
	{
		$root = self::testkitRoot();
		return strpos($path, $root.'/') === 0 ? substr($path, strlen($root) + 1) : $path;
	}

	/**
	 * @return string
	 */
	public static function testkitRoot()
	{
		return dirname(__DIR__, 3);
	}
}
