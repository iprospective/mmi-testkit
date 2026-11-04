<?php
/**
 * Crée ou met à jour le compte HTTP de recette TestKit dans Dolibarr.
 *
 * Usage :
 *   MMI_TEST_HTTP_USER=testkit MMI_TEST_HTTP_PASSWORD=... \
 *     php plugins/dolibarr/scripts/create-test-user.php /path/to/htdocs
 *
 * Le mot de passe est lu dans l'environnement, jamais dans argv.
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
$r = $u->setPassword($admin, $pass, 0, 0, 1);
if ($r <= 0) {
	fwrite(STDERR, "password: ".$u->error."\n");
	exit(1);
}
echo "user $login ready id=".$u->id."\n";
