<?php
/**
 * Jeu de données de la carte de couverture « liste des tiers » (RM3860, étape 2).
 *
 * Usage :
 *   php plugins/dolibarr/scripts/fixtures-societe-list.php <htdocs> create   # purge puis recrée
 *   php plugins/dolibarr/scripts/fixtures-societe-list.php <htdocs> purge
 *
 * Six tiers `ZZTK …` (codes client/fournisseur générés par l'instance), une catégorie client `ZZTK cat`, un commercial
 * affecté (le compte MMI_TEST_HTTP_USER). Valeurs choisies pour que chaque tri ait un ordre
 * attendu sans ambiguïté et que chaque filtre garde un sous-ensemble connu. Idempotent :
 * `create` purge d'abord tout ce qui porte le préfixe. Environnement de recette uniquement.
 */
if ($argc < 3 || !in_array($argv[2], array('create', 'purge'), true)) {
	fwrite(STDERR, "usage: fixtures-societe-list.php <htdocs> create|purge\n");
	exit(2);
}
define('NOSESSION', 1);
define('NOREQUIREMENU', 1);
define('NOREQUIREHTML', 1);
define('NOREQUIREAJAX', 1);
chdir(rtrim($argv[1], '/'));
require './master.inc.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';

$admin = new User($db);
$admin->fetch(1);
$admin->loadRights();
$user = $admin;

const PREFIX = 'ZZTK';

function purge($db, $admin)
{
	$n = 0;
	$res = $db->query("SELECT rowid FROM ".MAIN_DB_PREFIX."societe WHERE nom LIKE '".PREFIX." %'");
	while ($res && ($o = $db->fetch_object($res))) {
		$s = new Societe($db);
		if ($s->fetch($o->rowid) > 0 && $s->delete($o->rowid, $admin) > 0) {
			$n++;
		}
	}
	$res = $db->query("SELECT rowid FROM ".MAIN_DB_PREFIX."categorie WHERE label LIKE '".PREFIX." %'");
	while ($res && ($o = $db->fetch_object($res))) {
		$c = new Categorie($db);
		if ($c->fetch($o->rowid) > 0) {
			$c->delete($admin);
		}
	}
	return $n;
}

$purged = purge($db, $admin);
if ($argv[2] === 'purge') {
	echo "purge : $purged tiers supprimé(s)\n";
	exit(0);
}

// Types de tiers présents dans le dictionnaire (ids du dictionnaire standard : 2 grande entreprise, 4 TPE, 8 particulier).
// client : 1 client, 2 prospect, 3 client+prospect, 0 aucun ; status : 1 ouvert, 0 clos.
$rows = array(
	array('ZZTK Alpha',   'ZZTK-C01', 1, 0, 1, '75001', '0102030401', 2),
	array('ZZTK Bravo',   'ZZTK-C02', 2, 0, 1, '69002', '0102030402', 4),
	array('ZZTK Charlie', 'ZZTK-C03', 0, 1, 1, '13003', '0102030403', 8),
	array('ZZTK Delta',   'ZZTK-C04', 1, 1, 0, '33004', '0102030404', 2),
	array('ZZTK Echo',    'ZZTK-C05', 3, 0, 1, '59005', '0102030405', 4),
	array('ZZTK Foxtrot', 'ZZTK-C06', 1, 0, 1, '06006', '0102030406', 8),
);

$cat = new Categorie($db);
$cat->label = PREFIX.' cat';
$cat->type = Categorie::TYPE_CUSTOMER;
$catId = $cat->create($admin);
if ($catId <= 0) {
	fwrite(STDERR, "catégorie : ".$cat->error."\n");
	exit(1);
}

$sales = new User($db);
$salesLogin = getenv('MMI_TEST_HTTP_USER') ?: 'karl';
$salesId = $sales->fetch(0, $salesLogin) > 0 ? (int) $sales->id : 0;

$made = 0;
foreach ($rows as $i => $r) {
	list($name, $code, $client, $fourn, $status, $zip, $phone, $typent) = $r;
	$s = new Societe($db);
	$s->name = $name;
	$s->client = $client;
	$s->fournisseur = $fourn;
	// Codes générés par le module de numérotation de l'instance (-1 = automatique) : un code
	// imposé est refusé par les modules à masque. Ordre de création = ordre des codes.
	$s->code_client = ($client > 0) ? -1 : '';
	$s->code_fournisseur = $fourn ? -1 : '';
	$s->status = $status;
	$s->zip = $zip;
	$s->town = 'Ville '.$code;
	$s->phone = $phone;
	$s->typent_id = $typent;
	$s->country_id = 1;
	$id = $s->create($admin);
	if ($id <= 0) {
		fwrite(STDERR, "$name : ".$s->error.' '.implode(' ', (array) $s->errors)."\n");
		exit(1);
	}
	if ($status === 0) {
		$s->setStatut(0);
	}
	// Alpha et Echo : catégorie client + commercial — sous-ensemble connu pour ces deux filtres.
	if (in_array($name, array('ZZTK Alpha', 'ZZTK Echo'), true)) {
		$cat->add_type($s, Categorie::TYPE_CUSTOMER);
		if ($salesId) {
			$s->add_commercial($admin, $salesId);
		}
	}
	$made++;
}
echo "create : $made tiers, catégorie #$catId, commercial ".($salesId ? $salesLogin : 'aucun')." (purge préalable : $purged)\n";
