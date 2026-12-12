<?php
namespace Mmi\TestKit\Workflows;

use Mmi\TestKit\Fixtures\CommittedDb;
use Mmi\TestKit\Hurl\HurlSuite;
use Mmi\TestKit\TestCase;

/**
 * Liste des tiers, scénarios Hurl écrits À LA MAIN depuis la carte de couverture (RM3860), en mode hybride (RM3857) :
 *
 *   1. PHP   pose le jeu de données ZZTK (plugins/dolibarr/scripts/fixtures-societe-list.php create) ;
 *            et lit l'id du compte de recette, commercial du jeu (variable Hurl `saleid`) ;
 *   2. Hurl  joue societe/10_list.hurl (tris, filtres, filtre puis tri, formulaire, pagination, boutons),
 *            et societe/25_list_v25.hurl à partir de Dolibarr 25 ;
 *   3. PHP   retire le jeu de données (purge), même si un scénario a échoué.
 *
 * Le jeu de données est créé par un processus PHP à part : ses écritures sont commitées, le serveur web les voit (la
 * transaction du Runner, elle, ne l'est pas). Placer la suite avant les suites CLI du manifeste.
 *
 * Manifeste :
 *   - id: societe_list
 *     class: Mmi\TestKit\Workflows\SocieteList
 */
class SocieteList
{
	const DIR = 'plugins/dolibarr/hurl';
	const FIXTURES = 'plugins/dolibarr/scripts/fixtures-societe-list.php';

	private $ctx;
	private $test;
	private $suite;

	public function __construct($ctx, TestCase $test, $suite = array())
	{
		$this->ctx = is_array($ctx) ? $ctx : array();
		$this->test = $test;
		$this->suite = is_array($suite) ? $suite : array();
	}

	/**
	 * Scénarios à jouer selon la version de Dolibarr testée.
	 *
	 * @param string $version
	 * @return string[] relatifs à plugins/dolibarr/hurl
	 */
	public static function scenarios($version)
	{
		$files = array('societe/10_list.hurl');
		if ($version !== '' && version_compare($version, '25.0.0-alpha', '>=')) {
			$files[] = 'societe/25_list_v25.hurl';
		}
		return $files;
	}

	/**
	 * Filtre commercial de la liste des tiers selon la version : multisélection `search_sale[]` depuis Dolibarr 21,
	 * sélecteur simple `search_sale` avant (GETPOSTINT) — un `search_sale[]` y est ignoré et la liste n'est pas filtrée.
	 *
	 * @param string $version
	 * @return array{sale_param: string, sale_query: string}
	 */
	public static function saleFilter($version)
	{
		if ($version !== '' && version_compare($version, '21.0.0-alpha', '<')) {
			return array('sale_param' => 'search_sale', 'sale_query' => 'search_sale');
		}
		return array('sale_param' => 'search_sale[]', 'sale_query' => 'search_sale%5B%5D');
	}

	public function run()
	{
		$t = $this->test;
		if ((string) getenv('MMI_TEST_HTTP_USER') === '' || (string) getenv('MMI_TEST_HTTP_PASSWORD') === '') {
			$t->warn('Hurl ignoré', 'MMI_TEST_HTTP_USER / MMI_TEST_HTTP_PASSWORD non définis');
			return;
		}
		$root = isset($this->ctx['root']) ? (string) $this->ctx['root'] : '';
		if ($root === '' || !is_file($root.'/master.inc.php')) {
			$t->fail('racine Dolibarr', 'introuvable : '.$root);
			return;
		}

		$t->etape('1. jeu de données ZZTK');
		if (!$this->fixtures($root, 'create')) {
			return;
		}
		try {
			$saleid = $this->saleId();
			if ($saleid <= 0) {
				return;
			}
			$t->etape('2. scénarios Hurl');
			$files = array();
			foreach (self::scenarios(HurlSuite::appVersion($this->ctx)) as $file) {
				$files[] = self::DIR.'/'.$file;
			}
			$suite = new HurlSuite($this->ctx, $t, array(
				'files' => $files,
				'setup' => self::DIR.'/session/login.hurl',
				'insecure' => !empty($this->suite['insecure']),
				'resolve' => isset($this->suite['resolve']) ? $this->suite['resolve'] : array(),
			));
			$suite->run(array_merge(array('saleid' => (string) $saleid), self::saleFilter(HurlSuite::appVersion($this->ctx))));
		} finally {
			$t->etape('3. retrait du jeu de données');
			$this->fixtures($root, 'purge');
		}
	}

	/**
	 * Id du compte de recette, que le jeu de données affecte comme commercial (filtre search_sale[] du scénario).
	 *
	 * @return int 0 si introuvable (échec enregistré)
	 */
	private function saleId()
	{
		$db = new CommittedDb();
		if (!$db->ok()) {
			$this->test->fail('base de recette', $db->error);
			return 0;
		}
		$login = (string) getenv('MMI_TEST_HTTP_USER');
		$id = (int) $db->scalar("SELECT u.rowid FROM ".$db->prefix."user u JOIN ".$db->prefix."societe_commerciaux sc ON sc.fk_user = u.rowid"
			." JOIN ".$db->prefix."societe s ON s.rowid = sc.fk_soc WHERE u.login = '".$db->escape($login)."' AND s.nom = 'ZZTK Alpha' LIMIT 1");
		$db->close();
		if ($id <= 0) {
			$this->test->fail('commercial du jeu de données', 'le compte '.$login.' n\'est pas commercial de « ZZTK Alpha »');
		}
		return $id;
	}

	/**
	 * @param string $root
	 * @param string $action create|purge
	 * @return bool
	 */
	private function fixtures($root, $action)
	{
		$cmd = escapeshellarg(PHP_BINARY).' '.escapeshellarg(HurlSuite::testkitRoot().'/'.self::FIXTURES)
			.' '.escapeshellarg($root).' '.escapeshellarg($action).' 2>&1';
		exec($cmd, $out, $code);
		if ($code !== 0) {
			$this->test->fail('fixtures '.$action, trim(implode("\n", $out)));
			return false;
		}
		$this->test->ok('fixtures '.$action, true);
		return true;
	}
}
