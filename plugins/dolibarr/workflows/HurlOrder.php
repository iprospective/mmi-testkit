<?php
namespace Mmi\TestKit\Workflows;

use Mmi\TestKit\Fixtures\CommittedDb;
use Mmi\TestKit\Hurl\HurlSuite;
use Mmi\TestKit\TestCase;

/**
 * Mode hybride PHP + Hurl (RM3857) : commande client par l'interface web.
 *
 *   1. PHP   prépare : un tiers client actif, une référence client unique, la date du jour ;
 *   2. Hurl  joue le parcours (business/order-create.hurl) avec ces valeurs en variables ;
 *   3. PHP   vérifie l'état final EN BASE : commande validée, une ligne, montants ;
 *   4. Hurl  supprime la commande par l'interface (business/order-delete.hurl) ;
 *   5. PHP   vérifie qu'il n'en reste rien.
 *
 * Hurl fait la navigation (formulaires, jetons CSRF, redirections), PHP garde ce que Hurl ne sait pas faire : choisir
 * des fixtures et contrôler la base. Le DSL de gestes n'est pas étendu pour ça (décision du 26/11).
 *
 * Manifeste :
 *   - id: hurl_order
 *     class: Mmi\TestKit\Workflows\HurlOrder
 *
 * Écritures commitées par le serveur web, pas par la transaction du Runner : placer la suite avant les suites CLI
 * (comme http_business). Compte de recette absent : avertissement, rien n'est joué.
 */
class HurlOrder
{
	const DIR = 'plugins/dolibarr/hurl';

	private $ctx;
	private $test;
	private $suite;

	public function __construct($ctx, TestCase $test, $suite = array())
	{
		$this->ctx = is_array($ctx) ? $ctx : array();
		$this->test = $test;
		$this->suite = is_array($suite) ? $suite : array();
	}

	public function run()
	{
		$t = $this->test;
		if ((string) getenv('MMI_TEST_HTTP_USER') === '' || (string) getenv('MMI_TEST_HTTP_PASSWORD') === '') {
			$t->warn('Hurl ignoré', 'MMI_TEST_HTTP_USER / MMI_TEST_HTTP_PASSWORD non définis');
			return;
		}
		$db = new CommittedDb();
		if (!$db->ok()) {
			$t->fail('base de recette', $db->error);
			return;
		}
		$p = $db->prefix;

		// 1. Fixtures PHP
		$t->etape('1. fixtures PHP');
		$socid = (int) $db->scalar('SELECT rowid FROM '.$p.'societe WHERE client IN (1,3) AND status = 1 ORDER BY rowid DESC LIMIT 1');
		if ($socid <= 0) {
			$t->warn('Hurl ignoré', 'aucun tiers client actif sur la recette');
			return;
		}
		$ref = 'ZZHURL'.date('YmdHis').mt_rand(10, 99);
		$now = getdate();
		$vars = array(
			'socid' => (string) $socid,
			'ref_client' => $ref,
			'day' => (string) $now['mday'],
			'month' => (string) $now['mon'],
			'year' => (string) $now['year'],
		);

		// 2. Parcours Hurl
		$t->etape('2. parcours Hurl');
		$create = $this->hurl('business/order-create.hurl')->run($vars);
		$id = (int) $db->scalar("SELECT rowid FROM ".$p."commande WHERE ref_client = '".$db->escape($ref)."' ORDER BY rowid DESC LIMIT 1");

		// 3. Vérification en base
		$t->etape('3. vérification PHP en base');
		if ($id <= 0) {
			$t->fail('commande en base', 'aucune commande '.$ref.($create ? '' : ' (parcours non joué)'));
			return;
		}
		$t->check('commande validée (fk_statut)', (int) $db->scalar('SELECT fk_statut FROM '.$p.'commande WHERE rowid = '.$id), 1);
		$t->check('commande sur le tiers de la fixture', (int) $db->scalar('SELECT fk_soc FROM '.$p.'commande WHERE rowid = '.$id), $socid);
		$t->check('une ligne', (int) $db->scalar('SELECT COUNT(*) FROM '.$p.'commandedet WHERE fk_commande = '.$id), 1);
		$t->checkClose('total HT = 10', $db->scalar('SELECT total_ht FROM '.$p.'commande WHERE rowid = '.$id), 10);
		$t->checkClose('total TTC = 12', $db->scalar('SELECT total_ttc FROM '.$p.'commande WHERE rowid = '.$id), 12);

		// 4. Nettoyage par l'interface, 5. vérifié en base
		$t->etape('4. nettoyage Hurl');
		$this->hurl('business/order-delete.hurl')->run(array('order_id' => (string) $id));
		$t->etape('5. vérification du nettoyage');
		$t->check('commande supprimée', (int) $db->scalar('SELECT COUNT(*) FROM '.$p.'commande WHERE rowid = '.$id), 0);
		$t->check('lignes supprimées', (int) $db->scalar('SELECT COUNT(*) FROM '.$p.'commandedet WHERE fk_commande = '.$id), 0);
		$db->close();
	}

	/**
	 * @param string $file relatif à plugins/dolibarr/hurl
	 * @return HurlSuite
	 */
	private function hurl($file)
	{
		return new HurlSuite($this->ctx, $this->test, array(
			'files' => array(self::DIR.'/'.$file),
			'setup' => self::DIR.'/session/login.hurl',
			'insecure' => !empty($this->suite['insecure']),
			'resolve' => isset($this->suite['resolve']) ? $this->suite['resolve'] : array(),
		));
	}
}
