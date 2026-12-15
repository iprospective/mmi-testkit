<?php
namespace Mmi\TestKit\Workflows;

use Mmi\TestKit\Http\Client;
use Mmi\TestKit\TestCase;

/**
 * Parcours HTTP métier : commande, facture, paiement et CSRF.
 *
 * Le workflow utilise un client HTTP réel (cookies, formulaire, token) et un
 * tiers existant de l'environnement de recette. Les objets créés restent dans
 * la base de recette : ils sont identifiés par ZZ TESTKIT HTTP.
 */
class HttpBusiness
{
	private $ctx;
	private $test;
	private $baseUrl;
	private $client;

	public function __construct($ctx, TestCase $test, $suite = array())
	{
		$this->ctx = $ctx;
		$this->test = $test;
	}

	public function run()
	{
		$t = $this->test;
		// RM3846 : l'URL de l'env TESTÉ, résolue par le Runner (--env-url, contrat d'env, manifeste, instance) —
		// plus celle écrite dans le manifeste, qui envoyait les requêtes sur une autre recette.
		$this->baseUrl = \Mmi\TestKit\Hurl\HurlSuite::envUrl($this->ctx);
		$user = (string) getenv('MMI_TEST_HTTP_USER');
		$pass = (string) getenv('MMI_TEST_HTTP_PASSWORD');
		if ($this->baseUrl === '') {
			$t->fail('URL HTTP', 'ni --env-url, ni contrat d\'env, ni env.url dans le manifeste');
			return;
		}
		if ($user === '' || $pass === '') {
			$t->warn('HTTP métier ignoré', 'MMI_TEST_HTTP_USER / MMI_TEST_HTTP_PASSWORD non définis');
			return;
		}

		$socid = (int) $this->scalar('SELECT rowid FROM '.$this->prefix().'societe WHERE client IN (1,2) AND status = 1 ORDER BY rowid DESC LIMIT 1');
		if ($socid <= 0) {
			$t->warn('HTTP métier ignoré', 'aucun tiers client disponible pour la recette');
			return;
		}

		$this->client = new Client($this->baseUrl);
		$this->login($user, $pass);
		if (!$this->client->isAuthenticated()) {
			$t->fail('login HTTP métier', 'session non authentifiée');
			return;
		}

		$now = getdate();
		$date = array(
			'remonth' => (string) $now['mon'],
			'reday' => (string) $now['mday'],
			'reyear' => (string) $now['year'],
		);

		$this->checkCsrfRefusal($socid, $date);

		$t->etape('1. Commande par HTTP');
		$oid = $this->createOrder($socid, $date);
		if ($oid <= 0) {
			$t->fail('commande HTTP', 'url='.$this->client->lastUrl.' '.$this->errorSnippet());
			return;
		}
		$t->ok('la commande est créée par HTTP', true);

		$this->addOrderLine($oid);
		$t->ok('la ligne est ajoutée par HTTP', $this->scalar('SELECT COUNT(*) FROM '.$this->prefix().'commandedet WHERE fk_commande = '.((int) $oid)) > 0);
		$t->ok('la commande est validée par HTTP', $this->validateOrder($oid));

		$t->etape('2. Facture par HTTP');
		$fid = $this->createInvoice($socid, $oid, $date);
		if ($fid <= 0) {
			$t->fail('facture HTTP', 'url='.$this->client->lastUrl.' '.$this->errorSnippet());
			return;
		}
		$t->ok('la facture est créée depuis la commande', $this->scalar('SELECT COUNT(*) FROM '.$this->prefix().'facturedet WHERE fk_facture = '.((int) $fid)) > 0);
		$t->ok('la facture est validée par HTTP', $this->validateInvoice($fid));

		$t->etape('3. Paiement par HTTP');
		$this->payInvoice($fid, $date);
	}

	private function login($user, $pass)
	{
		$this->client->get('/index.php');
		$this->client->postForm('/index.php', array(
			'token' => $this->client->token(),
			'actionlogin' => 'login',
			'loginfunction' => 'loginfunction',
			'username' => $user,
			'password' => $pass,
			'tz' => '0',
		));
	}

	private function checkCsrfRefusal($socid, $date)
	{
		$t = $this->test;
		$ref = 'ZZHTTPCSRF'.time().mt_rand(10, 99);
		$this->client->postForm('/commande/card.php?action=add&socid='.((int) $socid), array_merge($date, array(
			'token' => 'invalid-csrf-token',
			'action' => 'add',
			'socid' => (string) $socid,
			'ref_client' => $ref,
			'note_private' => 'ZZ TESTKIT HTTP CSRF',
			'cond_reglement_id' => '0',
			'mode_reglement_id' => '0',
		)));
		$count = (int) $this->scalar("SELECT COUNT(*) FROM ".$this->prefix()."commande WHERE ref_client = '".$this->escape($ref)."'");
		if ((int) getDolGlobalString('MAIN_SECURITY_CSRF_WITH_TOKEN') < 2) {
			$t->warn('CSRF métier non appliqué', 'MAIN_SECURITY_CSRF_WITH_TOKEN < 2 : token de formulaire non vérifié globalement');
			return;
		}
		$t->check('commande : token CSRF invalide refusé', $count, 0);
	}

	private function createOrder($socid, $date)
	{
		$path = '/commande/card.php?action=create&socid='.((int) $socid);
		$this->client->get($path);
		$token = $this->client->token();
		$this->client->postForm('/commande/card.php?action=add&socid='.((int) $socid), array_merge($date, array(
			'token' => $token,
			'action' => 'add',
			'socid' => (string) $socid,
			'ref_client' => 'ZZHTTP'.time().mt_rand(10, 99),
			'note_private' => 'ZZ TESTKIT HTTP COMMANDE',
			'cond_reglement_id' => '0',
			'mode_reglement_id' => '0',
		)));
		return $this->objectId(array('/[?&]id=(\d+)/', '/[?&]facid=(\d+)/'));
	}

	private function addOrderLine($oid)
	{
		$this->client->get('/commande/card.php?id='.((int) $oid));
		$token = $this->client->token();
		$this->client->postForm('/commande/card.php?id='.((int) $oid).'&action=addline', array(
			'token' => $token,
			'action' => 'addline',
			'id' => (string) $oid,
			'prod_entry_mode' => 'free',
			'type' => '1',
			'product_type' => '1',
			'dp_desc' => 'ZZ TESTKIT HTTP LIGNE',
			'price_ht' => '10',
			'qty' => '1',
			'tva_tx' => '20',
			'remise_percent' => '0',
			'info_bits' => '0',
		));
	}

	private function validateOrder($oid)
	{
		$this->client->get('/commande/card.php?id='.((int) $oid));
		$token = $this->client->token();
		$this->client->postForm('/commande/card.php?id='.((int) $oid).'&action=confirm_validate&confirm=yes', array(
			'token' => $token,
			'action' => 'confirm_validate',
			'confirm' => 'yes',
			'id' => (string) $oid,
		));
		return (int) $this->scalar('SELECT fk_statut FROM '.$this->prefix().'commande WHERE rowid = '.((int) $oid)) === 1;
	}

	private function createInvoice($socid, $oid, $date)
	{
		$path = '/compta/facture/card.php?action=create&socid='.((int) $socid).'&origin=commande&originid='.((int) $oid);
		$this->client->get($path);
		$token = $this->client->token();
		preg_match_all('/name="toselect\[\]"[^>]*value="(\d+)"/', $this->client->lastBody, $m);
		$lines = isset($m[1]) ? array_values(array_unique($m[1])) : array();
		$this->client->postForm('/compta/facture/card.php?action=add&socid='.((int) $socid).'&origin=commande&originid='.((int) $oid), array_merge($date, array(
			'token' => $token,
			'action' => 'add',
			'socid' => (string) $socid,
			'origin' => 'commande',
			'originid' => (string) $oid,
			'type' => '0',
			'note_private' => 'ZZ TESTKIT HTTP FACTURE',
			'cond_reglement_id' => '0',
			'mode_reglement_id' => '0',
			'toselect' => $lines,
		)));
		return $this->objectId(array('/[?&]facid=(\d+)/', '/[?&]id=(\d+)/'));
	}

	private function validateInvoice($fid)
	{
		$this->client->get('/compta/facture/card.php?id='.((int) $fid));
		$token = $this->client->token();
		$this->client->postForm('/compta/facture/card.php?id='.((int) $fid).'&action=confirm_valid&confirm=yes', array(
			'token' => $token,
			'action' => 'confirm_valid',
			'confirm' => 'yes',
			'id' => (string) $fid,
		));
		return (int) $this->scalar('SELECT fk_statut FROM '.$this->prefix().'facture WHERE rowid = '.((int) $fid)) === 1;
	}

	private function payInvoice($fid, $date)
	{
		$t = $this->test;
		$total = (float) $this->scalar('SELECT total_ttc FROM '.$this->prefix().'facture WHERE rowid = '.((int) $fid));
		$account = (int) $this->scalar('SELECT rowid FROM '.$this->prefix().'bank_account WHERE clos = 0 ORDER BY rowid LIMIT 1');
		$mode = (string) $this->scalar('SELECT code FROM '.$this->prefix().'c_paiement WHERE active = 1 ORDER BY id LIMIT 1');
		if ($total <= 0 || $account <= 0 || $mode === '') {
			$t->warn('paiement HTTP ignoré', 'facture, compte bancaire ou mode de paiement indisponible');
			return;
		}

		$this->prepareInvoiceDocuments($fid);
		$this->client->get('/compta/paiement.php?facid='.((int) $fid).'&action=create');
		$token = $this->client->token();
		$this->client->postForm('/compta/paiement.php?facid='.((int) $fid), array_merge($date, array(
			'token' => $token,
			'action' => 'confirm_paiement',
			'confirm' => 'yes',
			'facid' => (string) $fid,
			'socid' => (string) $this->scalar('SELECT fk_soc FROM '.$this->prefix().'facture WHERE rowid = '.((int) $fid)),
			'amount_'.((int) $fid) => (string) $total,
			'paiementcode' => $mode,
			'accountid' => (string) $account,
		)));
		$created = $this->scalar('SELECT COUNT(*) FROM '.$this->prefix().'paiement_facture WHERE fk_facture = '.((int) $fid)) > 0;
		if (!$created) {
			$t->fail('paiement HTTP', 'url='.$this->client->lastUrl.' '.$this->errorSnippet());
			return;
		}
		$t->ok('le paiement est créé par HTTP', true);

		$pid = (int) $this->scalar('SELECT fk_paiement FROM '.$this->prefix().'paiement_facture WHERE fk_facture = '.((int) $fid).' ORDER BY rowid DESC LIMIT 1');
		if ($pid > 0) {
			$this->client->get('/compta/paiement/card.php?id='.((int) $pid));
			$token = $this->client->token();
			$this->client->postForm('/compta/paiement/card.php?id='.((int) $pid).'&action=createbankpayment', array(
				'token' => $token,
				'action' => 'createbankpayment',
				'id' => (string) $pid,
				'accountid' => (string) $account,
			));
		}

		$paid = (float) $this->scalar('SELECT COALESCE(SUM(pf.amount), 0) FROM '.$this->prefix().'paiement_facture pf WHERE pf.fk_facture = '.((int) $fid));
		$t->checkClose('la facture est soldée par HTTP', $paid, $total);
	}

	/**
	 * Les PDF générés par le CLI peuvent appartenir à un autre utilisateur que
	 * le serveur web. Rendre le dossier et le PDF modifiables par le groupe
	 * partagé avant que le web ne régénère le document.
	 */
	private function prepareInvoiceDocuments($fid)
	{
		$ref = (string) $this->scalar('SELECT ref FROM '.$this->prefix().'facture WHERE rowid = '.((int) $fid));
		if ($ref === '') {
			return;
		}
		$dir = DOL_DATA_ROOT.'/facture/'.$ref;
		if (!is_dir($dir)) {
			@mkdir($dir, 0775, true);
		}
		@chmod($dir, 0775);
		$pdf = $dir.'/'.$ref.'.pdf';
		if (is_file($pdf)) {
			@chmod($pdf, 0664);
		}
	}

	private function errorSnippet()
	{
		if (preg_match('/<div[^>]*class="[^"]*error[^"]*"[^>]*>(.*?)<\/div>/is', $this->client->lastBody, $m)) {
			$text = trim(preg_replace('/\s+/', ' ', strip_tags($m[1])));
			if ($text !== '') {
				return $text;
			}
		}
		return 'aucun message exploitable';
	}

	private function objectId($patterns)
	{
		foreach ($patterns as $pattern) {
			if (preg_match($pattern, $this->client->lastUrl, $m)) {
				return (int) $m[1];
			}
		}
		return 0;
	}

	private function prefix()
	{
		global $conf;
		return $conf->db->prefix;
	}

	private function escape($value)
	{
		global $dolibarr_main_db_host, $dolibarr_main_db_user, $dolibarr_main_db_pass, $dolibarr_main_db_name, $dolibarr_main_db_port;
		$db = new \mysqli((string) $dolibarr_main_db_host, (string) $dolibarr_main_db_user, (string) $dolibarr_main_db_pass, (string) $dolibarr_main_db_name, (int) $dolibarr_main_db_port);
		$value = $db->real_escape_string((string) $value);
		$db->close();
		return $value;
	}

	private function scalar($sql)
	{
		global $dolibarr_main_db_host, $dolibarr_main_db_user, $dolibarr_main_db_pass, $dolibarr_main_db_name, $dolibarr_main_db_port;
		$db = new \mysqli((string) $dolibarr_main_db_host, (string) $dolibarr_main_db_user, (string) $dolibarr_main_db_pass, (string) $dolibarr_main_db_name, (int) $dolibarr_main_db_port);
		if ($db->connect_errno) {
			$this->test->fail('base de recette', $db->connect_error);
			return null;
		}
		$res = $db->query($sql);
		if (!$res) {
			$this->test->fail('requête de contrôle', $db->error);
			$db->close();
			return null;
		}
		$row = $res->fetch_row();
		$value = $row ? $row[0] : null;
		$db->close();
		return $value;
	}
}
