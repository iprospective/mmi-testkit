<?php
/**
 * Crée ou met à jour le compte HTTP de recette TestKit dans Dolibarr.
 *
 * Usage :
 *   MMI_TEST_HTTP_USER=testkit MMI_TEST_HTTP_PASSWORD=... \
 *     php plugins/dolibarr/scripts/create-test-user.php /path/to/htdocs
 *
 * Le mot de passe est lu dans l'environnement, jamais dans argv.
 * MMI_TEST_HTTP_LANG=en_US (optionnel) : langue du compte — utile aux scénarios Hurl natifs de Dolibarr.
 */
if ($argc < 2) {
	fwrite(STDERR, "usage: create-test-user.php <htdocs>\n");
	exit(2);
}
$root = rtrim($argv[1], '/');
require $root.'/master.inc.php';
$login = getenv('MMI_TEST_HTTP_USER') ?: 'testkit';
$pass = (string) getenv('MMI_TEST_HTTP_PASSWORD');
if ($pass === '') {
	fwrite(STDERR, "MMI_TEST_HTTP_PASSWORD requis\n");
	exit(2);
}
$admin = new User($db);
$admin->fetch(1);
$res = $db->query("SELECT rowid FROM ".MAIN_DB_PREFIX."user WHERE login='".$db->escape($login)."' LIMIT 1");
$row = $res ? $db->fetch_object($res) : null;
$u = new User($db);
if ($row) {
	$u->fetch((int) $row->rowid);
} else {
	$u->login = $login;
	$u->lastname = 'TestKit';
	$u->firstname = 'Recette';
	$u->email = $login.'@recette.local';
	$u->admin = 1;
	$u->statut = 1;
	$id = $u->create($admin);
	if ($id <= 0) {
		fwrite(STDERR, "create: ".$u->error."\n");
		exit(1);
	}
	$u->fetch($id);
}
$u->admin = 1;
$u->statut = 1;
if (method_exists($u, 'update')) {
	$u->update($admin);
}
// admin = 1 ne suffit pas toujours : Dolibarr répond « Access denied » sur commande/card.php à un admin sans les
// droits du module (RM3040, RM3857). Le compte de recette reçoit tous les droits des modules activés.
if ($u->addrights(0, 'allmodules', '', $conf->entity) < 0) {
	fwrite(STDERR, "rights: ".$u->error."\n");
	exit(1);
}
// MMI_TEST_HTTP_LANG (ex. en_US) : langue du compte, pas de l'instance. Les scénarios Hurl natifs de Dolibarr
// vérifient des libellés anglais ; une recette en français les ferait échouer sur la langue seule (RM3857).
$lang = (string) getenv('MMI_TEST_HTTP_LANG');
if ($lang !== '') {
	if (!preg_match('/^[a-z]{2}_[A-Z]{2}$/', $lang)) {
		fwrite(STDERR, "MMI_TEST_HTTP_LANG invalide : ".$lang."\n");
		exit(2);
	}
	require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
	$tab = array('MAIN_LANG_DEFAULT' => $lang);
	if (dol_set_user_param($db, $conf, $u, $tab) < 0) {
		fwrite(STDERR, "lang: ".$db->lasterror()."\n");
		exit(1);
	}
}
// setPassword() RENVOIE le mot de passe en clair : ne jamais afficher son retour.
$r = $u->setPassword($admin, $pass, 0, 0, 1);
if ($r <= 0) {
	fwrite(STDERR, "password: ".$u->error."\n");
	exit(1);
}
echo "user $login ready id=".$u->id."\n";
