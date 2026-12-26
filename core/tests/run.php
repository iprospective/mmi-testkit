<?php
/**
 * Tests sans dépendance externe : redaction, contrat d'environnement,
 * idempotence de l'historique et validité des schémas.
 */
require dirname(__DIR__).'/src/Autoload.php';

use Mmi\TestKit\Contract\EnvironmentContract;
use Mmi\TestKit\HistoryStore;
use Mmi\TestKit\Knowledge\KnowledgeClient;
use Mmi\TestKit\Http\Client;
use Mmi\TestKit\Security\Redactor;

$fails = 0;
function check($label, $condition)
{
	global $fails;
	echo ($condition ? 'OK  ' : 'KO  ').$label."\n";
	if (!$condition) {
		$fails++;
	}
}

$redacted = Redactor::string('password=hunter2 token=abc https://user:pass@example.test Bearer abc.def');
check('mot de passe redacté', strpos($redacted, 'hunter2') === false);
check('token redacté', strpos($redacted, 'abc') === false);
check('URL authentifiée redactée', strpos($redacted, 'user:pass') === false);
check('Bearer redacté', strpos($redacted, 'Bearer [REDACTED]') !== false);

$tmp = sys_get_temp_dir().'/mmi-testkit-tests-'.getmypid();
@mkdir($tmp, 0777, true);
$contractFile = $tmp.'/env.json';
file_put_contents($contractFile, json_encode(array(
	'schema' => 1,
	'project' => 'iprospective/test-kit',
	'env' => array(
		'name' => 'dolibarr-test-20',
		'kind' => 'recette',
		'tool' => 'dolibarr',
		'url' => 'https://example.test',
		'docroot' => '/tmp',
		'php' => '8.1',
		'credentials_ref' => 'vault://pm/test',
		'capabilities' => array('php', 'db'),
	),
)));
$contract = EnvironmentContract::load($contractFile);
check('contrat recette chargé', $contract->name() === 'dolibarr-test-20');

$bad = $tmp.'/bad.json';
file_put_contents($bad, json_encode(array(
	'schema' => 1,
	'project' => 'iprospective/test-kit',
	'env' => array(
		'name' => 'prod',
		'kind' => 'production',
		'tool' => 'dolibarr',
		'url' => 'https://example.test',
		'docroot' => '/tmp',
		'php' => '8.1',
		'credentials_ref' => 'vault://pm/test',
		'capabilities' => array('php'),
	),
)));
$rejected = false;
try {
	EnvironmentContract::load($bad);
} catch (\RuntimeException $e) {
	$rejected = true;
}
check('contrat non recette refusé', $rejected);

$client = new Client('http://example.test');
$client->lastBody = '<input type="hidden" name="token" value="abc123">';
check('token CSRF extrait', $client->token() === 'abc123');

$snapshot = $tmp.'/knowledge.json';
file_put_contents($snapshot, json_encode(array(
	'view' => 'tests',
	'knowledge_commit' => 'abc1234',
	'items' => array(array('id' => 'recipe:dolibarr/sales-chain')),
)));
$kc = new KnowledgeClient(array('snapshot' => $snapshot));
$kv = $kc->view('tests');
$kr = $kc->resolveRefs(array('tool:dolibarr', 'recipe:dolibarr/sales-chain', 'recipe:dolibarr/missing'), $kv);
check('knowledge commit lu', $kv['commit'] === 'abc1234');
check('knowledge refs resolues', $kr['missing'] === array('recipe:dolibarr/missing'));
unlink($snapshot);

$store = new HistoryStore($tmp.'/reports');
$run = array(
	'schema' => 1,
	'run_id' => 'test-run-1',
	'task' => 'RM0',
	'env' => 'test',
	'plugin' => 'dolibarr',
	'status' => 'passed',
	'date' => date('c'),
	'code' => array('branch' => 'main', 'commit' => 'abc1234', 'dirty' => false),
	'checks' => array('total' => 1, 'passed' => 1, 'failed' => 0, 'warnings' => 0),
	'summary' => array('checks' => 1, 'passed' => 1, 'failed' => 0, 'warnings' => 0, 'ok' => true, 'suites' => 0),
	'suites' => array(),
);
$store->save($run);
$store->save($run);
$history = file($tmp.'/reports/test/history.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
check('historique idempotent', count($history) === 1);

foreach (array('core/schema/environment.schema.json', 'core/schema/run.schema.json') as $schema) {
	$decoded = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/'.$schema), true);
	check('schéma JSON valide : '.$schema, is_array($decoded));
}

// Nettoyage.
foreach (glob($tmp.'/reports/test/*') as $file) {
	@unlink($file);
}
@rmdir($tmp.'/reports/test');
@rmdir($tmp.'/reports');
@unlink($contractFile);
@unlink($bad);
@rmdir($tmp);

// RM3523 — ModuleScripts : les tests qu'un module porte, rejoués sur la version déployée
require_once dirname(__DIR__, 2).'/plugins/dolibarr/workflows/ModuleScripts.php';
$doli = sys_get_temp_dir().'/mmi-testkit-modscripts-'.getmypid();
@mkdir($doli.'/custom/mmidemo/scripts', 0777, true);
file_put_contents($doli.'/custom/mmidemo/scripts/test_ok.php', '<?php echo "OK — démo\n"; exit(0);');
file_put_contents($doli.'/custom/mmidemo/scripts/test_ko.php', '<?php echo "  ✗ une vérification\n"; exit(1);');
if (!defined('DOL_DOCUMENT_ROOT')) {
	define('DOL_DOCUMENT_ROOT', $doli);
}
$lance = function ($suite) {
	ob_start();
	$tc = new \Mmi\TestKit\TestCase('mod', false);
	$w = new \Mmi\TestKit\Workflows\ModuleScripts(array(), $tc, $suite);
	$w->run();
	ob_end_clean();
	return $tc->summary();
};
$s = $lance(array('module' => 'mmidemo', 'scripts' => array(array('path' => 'scripts/test_ok.php', 'expect' => 'OK — démo'))));
check('ModuleScripts : un script qui passe → 0 échec', $s['failed'] === 0 && $s['passed'] >= 2);
$s = $lance(array('module' => 'mmidemo', 'scripts' => array(array('path' => 'scripts/test_ko.php', 'expect' => 'OK'))));
check('ModuleScripts : un script en échec → échec, et sa sortie en avertissement', $s['failed'] >= 1 && count($s['warnings']) === 1);
$s = $lance(array('module' => 'mmidemo', 'scripts' => array('scripts/test_absent.php')));
check('ModuleScripts : script absent de la version déployée → avertissement, pas succès', $s['failed'] === 0 && count($s['warnings']) === 1 && $s['passed'] === 0);
$s = $lance(array('module' => 'mmidemo', 'scripts' => array('../../../etc/passwd', '/etc/passwd')));
check('ModuleScripts : un chemin hors du module est refusé', $s['failed'] === 2);
$s = $lance(array('module' => 'inexistant', 'scripts' => array('scripts/test_ok.php')));
check('ModuleScripts : module non déployé → avertissement', $s['failed'] === 0 && count($s['warnings']) === 1);
$s = $lance(array('module' => '../x', 'scripts' => array('scripts/test_ok.php')));
check('ModuleScripts : nom de module douteux → échec', $s['failed'] === 1);
exec('rm -rf '.escapeshellarg($doli));

// RM3837 — plusieurs envs pour un même manifeste, et un run interrompu qui échoue avec un rapport
$m20 = new \Mmi\TestKit\Manifest();   // construit à la main : le test ne dépend pas d'une bibliothèque YAML
$m20->data = array('site' => 'dolibarr-test-20', 'env' => array('name' => 'dolibarr-test-20'), 'suites' => array(array('id' => 'x', 'class' => 'X')));
check('env : défaut = celui du manifeste', \Mmi\TestKit\Runner::envName($m20) === $m20->envName());
check('env : --env (ou le contrat) l\'emporte sur le manifeste', \Mmi\TestKit\Runner::envName($m20, array('env' => 'dolibarr-test-20-git')) === 'dolibarr-test-20-git');
check('env : une valeur vide ne remplace rien', \Mmi\TestKit\Runner::envName($m20, array('env' => '  ')) === $m20->envName());
$hist = sys_get_temp_dir().'/mmi-testkit-env-'.getmypid();
// le processus enfant reçoit le même chargeur (symfony/yaml via auto_prepend_file en local)
$bin = escapeshellarg(PHP_BINARY).(ini_get('auto_prepend_file') ? ' -d auto_prepend_file='.escapeshellarg(ini_get('auto_prepend_file')) : '').' '.escapeshellarg(dirname(__DIR__).'/bin/mmi-test');
if (function_exists('yaml_parse') || class_exists('Symfony\\Component\\Yaml\\Yaml')) {
	$o = shell_exec($bin.' --manifest='.escapeshellarg(dirname(__DIR__, 2).'/plugins/dolibarr/manifests/20.0-mmi.yml').' --env=recette-b --history --report-dir='.escapeshellarg($hist).' 2>&1');
	check('CLI : --env désigne l\'historique lu (recette-b, pas l\'env du manifeste)', strpos((string) $o, 'recette-b') !== false);
} else {
	echo "--  CLI --env : sauté (ni extension yaml ni symfony/yaml pour lire un manifeste)\n";
}
$gardien = $hist.'/gardien.php';
@mkdir($hist, 0777, true);
file_put_contents($gardien, '<?php require '.var_export(dirname(__DIR__).'/src/Autoload.php', true).';
$s = new \Mmi\TestKit\HistoryStore($argv[1]);
\Mmi\TestKit\Interruption::arm($s, array("env" => "recette-b", "task" => "RM1", "run_id" => "r1"), $argv[1]."/rapport.json");
\Mmi\TestKit\Interruption::suite("documents");
if ($argv[2] === "fin") { \Mmi\TestKit\Interruption::done(); }
exit(0); // TCPDF : die() en plein run');
exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($gardien).' '.escapeshellarg($hist.'/a').' meurt 2>/dev/null', $out, $code);
$r = is_file($hist.'/a/recette-b/r1.json') ? json_decode(file_get_contents($hist.'/a/recette-b/r1.json'), true) : array();
check('interruption : exit(0) en pleine suite → code 2', $code === 2);
check('interruption : rapport « interrupted », suite nommée, rangé sous l\'env', isset($r['status']) && $r['status'] === 'interrupted' && $r['interrupted_in'] === 'documents' && $r['summary']['ok'] === false);
check('interruption : le --report demandé est écrit aussi', is_file($hist.'/a/rapport.json'));
exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($gardien).' '.escapeshellarg($hist.'/b').' fin 2>/dev/null', $out, $code);
check('fin normale : code 0, aucun rapport d\'interruption', $code === 0 && !is_dir($hist.'/b'));
exec('rm -rf '.escapeshellarg($hist));

// RM3860 — carte de couverture : format générique + extracteur de liste Dolibarr.
$cmap = new \Mmi\TestKit\Coverage\CoverageMap('outil', 'x/list.php', array('version' => '1.0'));
check('carte : un élément ajouté', $cmap->add('sort', 'a.b', ' Nom &amp; <b>code</b> ') === true);
check('carte : doublon kind:id ignoré', $cmap->add('sort', 'a.b', 'autre') === false);
check('carte : id vide ignoré', $cmap->add('filter', '  ') === false);
check('carte : libellé nettoyé (balises, entités, espaces)', $cmap->elements('sort')[0]['label'] === 'Nom & code');
$threw = false;
try { $cmap->add('inconnu', 'x'); } catch (\InvalidArgumentException $e) { $threw = true; }
check('carte : kind inconnu refusé', $threw);
$arr = $cmap->toArray();
check('carte : méta + comptes dans l\'ordre des kinds', $arr['schema'] === 1 && $arr['tool'] === 'outil' && $arr['version'] === '1.0' && array_keys($arr['counts']) === \Mmi\TestKit\Coverage\CoverageMap::KINDS && $arr['counts']['sort'] === 1);

$lmap = (new \Mmi\TestKit\Plugins\Dolibarr\Coverage\ListPageExtractor())->extract(file_get_contents(dirname(__DIR__, 2).'/plugins/dolibarr/tests/fixtures/list-page.html'), 'societe/list.php');
$ids = function ($kind) use ($lmap) { return array_map(function ($e) { return $e['id']; }, $lmap->elements($kind)); };
check('liste : tris des seuls titres de colonnes (pas le lien hors <th>)', $ids('sort') === array('s.nom', 's.status'));
check('liste : filtres search_* sans hidden ni doublon _multiselect', $ids('filter') === array('search_nom', 'search_status', 'search_sale', 'search_category_customer_operator', 'search_date_start'));
$f = $lmap->elements('filter');
check('liste : type des filtres (texte, liste, multiple, opérateur, date)', $f[0]['type'] === 'text' && $f[1]['type'] === 'select' && $f[2]['type'] === 'multiselect' && $f[3]['type'] === 'operator' && $f[4]['type'] === 'date');
check('liste : valeurs d\'un select sans l\'option vide/-1', $f[1]['values'] === array('0', '1'));
$c = $lmap->elements('column');
check('liste : colonnes du sélecteur, sans checkforselects', $ids('column') === array('s.rowid', 's.nom'));
check('liste : visibilité des colonnes', $c[0]['visible'] === false && $c[1]['visible'] === true && $c[1]['label'] === 'Nom du tiers');
check('liste : actions de masse sans l\'option neutre, libellé depuis data-html', $ids('mass_action') === array('presend', 'predelete') && $lmap->elements('mass_action')[0]['label'] === 'Envoyer email');
check('liste : boutons de titre normalisés (action/mode gardés, contexte ôté, doublon fusionné, relatif résolu)', $ids('button') === array('societe/list.php?mode=common', 'societe/list.php?mode=kanban', 'societe/card.php?action=create', 'societe/stats/index.php', 'societe/list.php?action=checklastversion', 'js:Nouveau fichier'));
$hurl = (new \Mmi\TestKit\Plugins\Dolibarr\Coverage\ListHurlGenerator())->generate($lmap);
check('générateur : chaque tri dans les deux sens', substr_count($hurl, 'sortfield=s.nom&sortorder=') === 2 && substr_count($hurl, 'sortfield=s.status&sortorder=') === 2);
check('générateur : filtre texte = 1, conservé, puis clic sur un tri qui doit le porter', strpos($hurl, 'list.php?search_nom=1') !== false && strpos($hurl, "@value)\" == \"1\"") !== false && strpos($hurl, 'contains "search_nom"') !== false);
check('générateur : multisélection en [] et option sélectionnée', strpos($hurl, 'search_sale%5B%5D=1') !== false && strpos($hurl, "select[@name='search_sale[]']/option[@selected and @value='1']") !== false);
check('générateur : date et opérateur listés non testés, jamais appelés', strpos($hurl, 'non générés') !== false && strpos($hurl, '?search_date_start=') === false && strpos($hurl, '?search_category_customer_operator=') === false);
check('générateur : bouton javascript jamais appelé', strpos($hurl, 'javascript:') === false && strpos($hurl, 'js:Nouveau') !== false);
check('générateur : bouton à effet non cliqué, création cliquée', strpos($hurl, 'GET {{base_url}}/societe/list.php?action=checklastversion') === false && strpos($hurl, 'GET {{base_url}}/societe/card.php?action=create') !== false);
check('générateur : erreur SQL détectée (DB_ERROR, 200 exigé)', strpos($hurl, 'body not contains "DB_ERROR"') !== false && strpos($hurl, 'HTTP 200') !== false);
// Alignement sur l'adaptateur Hurl (RM3857) : la session vient du `setup` de la suite, pas du scénario.
check('générateur : aucune connexion dans le scénario (setup de la suite)', strpos($hurl, 'actionlogin: login') === false && strpos($hurl, 'POST {{base_url}}/index.php') === false && strpos($hurl, 'session/login.hurl') !== false);
check('générateur : session perdue = échec (formulaire de connexion refusé)', substr_count($hurl, "count(//input[@name='actionlogin'])\" == 0") >= 2);
$round = \Mmi\TestKit\Coverage\CoverageMap::fromArray(json_decode(json_encode($lmap->toArray()), true));
check('carte : relue depuis son JSON, même carte et même scénario', $round->toArray() === $lmap->toArray() && (new \Mmi\TestKit\Plugins\Dolibarr\Coverage\ListHurlGenerator())->generate($round) === $hurl);
$threw = false;
try { \Mmi\TestKit\Coverage\CoverageMap::fromArray(array('tool' => 'x', 'page' => 'p', 'elements' => array(array('kind' => 'inconnu', 'id' => 'a')))); } catch (\InvalidArgumentException $e) { $threw = true; }
check('carte : JSON invalide refusé (kind inconnu)', $threw);
$covDir = dirname(__DIR__, 2).'/plugins/dolibarr/coverage';
$withLogin = array();
$scenarios = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($covDir, FilesystemIterator::SKIP_DOTS)) as $f) {
	if (substr($f->getFilename(), -5) === '.hurl') {
		$scenarios++;
		if (strpos(file_get_contents($f->getPathname()), 'actionlogin: login') !== false) {
			$withLogin[] = substr($f->getPathname(), strlen($covDir) + 1);
		}
	}
}
check('scénarios générés commités : aucun ne se connecte lui-même ('.$scenarios.' fichiers)', $scenarios > 0 && $withLogin === array());
$missing = array();
foreach (glob($covDir.'/*/pages.txt') as $pages) {
	$v = basename(dirname($pages));
	foreach (file($pages, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $page) {
		if ($page[0] !== '#' && is_file($covDir.'/'.$v.'/maps/'.preg_replace('/\.php$/', '', $page).'.json') && !is_file($covDir.'/'.$v.'/hurl/'.preg_replace('/\.php$/', '', $page).'.hurl')) {
			$missing[] = $v.'/'.$page;
		}
	}
}
check('scénarios générés commités : une carte = un scénario, par version', $missing === array());
$oldMap = \Mmi\TestKit\Coverage\CoverageMap::fromArray(array('tool' => 'dolibarr', 'page' => 'x/list.php', 'elements' => array(
	array('kind' => 'button', 'id' => 'x/javascript:void(0);', 'label' => 'Nouveau', 'href' => '/x/javascript:void(0);'),
)));
$oldHurl = (new \Mmi\TestKit\Plugins\Dolibarr\Coverage\ListHurlGenerator())->generate($oldMap);
check('générateur : bouton javascript d\'une carte ancienne (sans js) jamais appelé', strpos($oldHurl, 'GET {{base_url}}/x/javascript:') === false && strpos($oldHurl, 'non cliqués') !== false);
$jsCalls = array();
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($covDir, FilesystemIterator::SKIP_DOTS)) as $f) {
	if (substr($f->getFilename(), -5) === '.hurl' && preg_match('#^GET .*javascript:#mi', file_get_contents($f->getPathname()))) {
		$jsCalls[] = substr($f->getPathname(), strlen($covDir) + 1);
	}
}
check('scénarios générés commités : aucune URL javascript: appelée', $jsCalls === array());
check('version : majeure lue de la version complète', \Mmi\TestKit\Hurl\HurlSuite::appMajor('25.0.0-beta') === '25' && \Mmi\TestKit\Hurl\HurlSuite::appMajor('') === '');
check('version : app_version du contexte prioritaire', \Mmi\TestKit\Hurl\HurlSuite::appVersion(array('app_version' => '23.0.1')) === '23.0.1');
check('liste des tiers : filtre commercial simple jusqu\'à la 20, multisélection à partir de la 21', \Mmi\TestKit\Workflows\SocieteList::saleFilter('20.0.4') === array('sale_param' => 'search_sale', 'sale_query' => 'search_sale') && \Mmi\TestKit\Workflows\SocieteList::saleFilter('21.0.0') === array('sale_param' => 'search_sale[]', 'sale_query' => 'search_sale%5B%5D'));
check('liste des tiers : 10_list partout, 25_list_v25 à partir de la 25', \Mmi\TestKit\Workflows\SocieteList::scenarios('24.0.3') === array('societe/10_list.hurl') && \Mmi\TestKit\Workflows\SocieteList::scenarios('25.0.0-beta') === array('societe/10_list.hurl', 'societe/25_list_v25.hurl'));
foreach (array('10_list.hurl', '25_list_v25.hurl') as $f) {
	check('liste des tiers : '.$f.' ne se connecte pas lui-même', strpos(file_get_contents(dirname(__DIR__, 2).'/plugins/dolibarr/hurl/societe/'.$f), 'actionlogin: login') === false);
}
check('liste : tailles de page lues depuis <option name>', $ids('limit') === array('10', '25'));
// RM3857 — adaptateur Hurl : rapport traduit, URL d'env, suite de manifeste, mode hybride
use Mmi\TestKit\Hurl\HurlRunner;
use Mmi\TestKit\Hurl\HurlSuite;

$fx = dirname(__DIR__).'/tests/fixtures/hurl';
$parsed = HurlRunner::parse(json_decode(file_get_contents($fx.'/report-sample.json'), true), array('/s/ok.hurl', '/s/ko.hurl', '/s/down.hurl', '/s/jamais-joue.hurl'), "error: HTTP connection\n  --> /s/down.hurl:1:5\n   | connexion refusée\n", 3, '/s');
check('hurl : un fichier réussi = un contrôle OK, requêtes comptées', $parsed[0]['ok'] === true && $parsed[0]['requests'] === 2 && $parsed[0]['file'] === 'ok.hurl');
check('hurl : assertion en échec → message de Hurl', $parsed[1]['ok'] === false && strpos($parsed[1]['error'], 'Assert failure') === 0);
check('hurl : erreur d\'exécution → message lu sur stderr', $parsed[2]['ok'] === false && strpos($parsed[2]['error'], 'connexion refusée') !== false);
check('hurl : fichier absent du rapport → échec, jamais succès silencieux', $parsed[3]['ok'] === false && $parsed[3]['error'] !== '');

$cmd = (new HurlRunner('/bin/hurl'))->command(array('/s/a.hurl'), array('base_url' => 'https://recette.example', 'user' => 'agent'), '/tmp/r', array('jobs' => 0, 'insecure' => true, 'resolve' => array('recette.example:443:127.0.0.1')));
check('hurl : variables en --variable, --jobs ≥ 1, options passées', in_array('base_url=https://recette.example', $cmd, true) && $cmd[array_search('--jobs', $cmd) + 1] === '1' && in_array('--insecure', $cmd, true) && in_array('recette.example:443:127.0.0.1', $cmd, true));
check('hurl : aucun secret sur la ligne de commande', strpos(implode(' ', $cmd), 'password') === false);

$exp = HurlRunner::expand(array($fx.'/scenarios', $fx.'/absent'), array('*/sub/*'));
check('hurl : dossiers développés en .hurl triés, exclusions appliquées', array_map('basename', $exp['files']) === array('a-public.hurl', 'b-session.hurl'));
check('hurl : chemin introuvable signalé', $exp['missing'] === array($fx.'/absent'));
$exp = HurlRunner::expand(array($fx.'/scenarios'), array(), array('*/b-*.hurl', '*/c-*.hurl'));
check('hurl : include ne garde que les motifs donnés', array_map('basename', $exp['files']) === array('b-session.hurl', 'c-fails.hurl'));

$mu = new \Mmi\TestKit\Manifest();
$mu->data = array('env' => array('url' => 'https://manifeste.example/'), 'suites' => array());
check('url d\'env : défaut = env.url du manifeste, sans / final', \Mmi\TestKit\Runner::envUrl($mu) === 'https://manifeste.example');
check('url d\'env : sans --env-url, contrat ni env.url → URL déclarée par l\'instance', \Mmi\TestKit\Runner::envUrl(new \Mmi\TestKit\Manifest(), array(), 'http://recette.example/doli/') === 'http://recette.example/doli');
check('url d\'env : le manifeste prime sur l\'URL déclarée par l\'instance', \Mmi\TestKit\Runner::envUrl($mu, array(), 'http://recette.example') === 'https://manifeste.example');
// RM3846 : la suite HTTP métier vise l'URL de l'env TESTÉ (résolue par le Runner), plus celle écrite dans le manifeste
require_once __DIR__.'/../../plugins/dolibarr/workflows/HttpBusiness.php';
putenv('MMI_TEST_HTTP_USER'); putenv('MMI_TEST_HTTP_PASSWORD');
$hb = new \Mmi\TestKit\Workflows\HttpBusiness(array('env_url' => 'https://recette-git.example/', 'manifest' => array('env' => array('url' => 'https://manifeste.example'))), new \Mmi\TestKit\TestCase('http', false));
$hb->run();
$rp = new ReflectionProperty($hb, 'baseUrl'); $rp->setAccessible(true);
check('http métier : vise l\'URL de l\'env testé (--env-url, contrat), pas celle du manifeste', $rp->getValue($hb) === 'https://recette-git.example');
check('CI : ENV_URL transmis à mmi-test (--env-url)', strpos((string) file_get_contents(__DIR__.'/../../.gitlab-ci.yml'), '--env-url="$ENV_URL"') !== false);
check('url d\'env : --env-url ou le contrat l\'emporte', \Mmi\TestKit\Runner::envUrl($mu, array('env_url' => 'https://recette-b.example')) === 'https://recette-b.example');
check('url d\'env : le contrat expose env.url', $contract->url() === 'https://example.test');
check('suite type: hurl → adaptateur Hurl', \Mmi\TestKit\Runner::suiteClass(array('id' => 'x', 'type' => 'hurl')) === HurlSuite::class);
check('suite class: → workflow PHP, type inconnu → rien', \Mmi\TestKit\Runner::suiteClass(array('class' => 'A\\B')) === 'A\\B' && \Mmi\TestKit\Runner::suiteClass(array('type' => 'robot')) === '');

$hurlSuite = function (array $suite, array $extra = array(), $ctx = null) {
	ob_start();
	$tc = new \Mmi\TestKit\TestCase('hurl', false);
	$files = (new HurlSuite($ctx !== null ? $ctx : $GLOBALS['hurlCtx'], $tc, $suite))->run($extra);
	ob_end_clean();
	return array($tc->summary(), $files);
};
$GLOBALS['hurlCtx'] = array('manifest' => array('env' => array('url' => 'http://127.0.0.1:1')));
putenv('MMI_TEST_HTTP_USER');
putenv('MMI_TEST_HTTP_PASSWORD');
list($s) = $hurlSuite(array('files' => array('core/tests/fixtures/hurl/scenarios')));
check('hurl suite : compte de recette absent → avertissement, rien joué', $s['failed'] === 0 && $s['passed'] === 0 && count($s['warnings']) === 1);
list($s) = $hurlSuite(array('files' => array('core/tests/fixtures/hurl/scenarios')), array(), array());
check('hurl suite : sans URL d\'env → échec', $s['failed'] === 1);

if (HurlRunner::locate() === '') {
	echo "--  hurl : tests d'exécution sautés (hurl absent : PATH, ~/.local/bin ou MMI_TEST_HURL_BIN)\n";
} else {
	$port = 0;
	$sock = @stream_socket_server('tcp://127.0.0.1:0');
	if ($sock) {
		$port = (int) substr(strrchr(stream_socket_get_name($sock, false), ':'), 1);
		fclose($sock);
	}
	$srv = proc_open(array(PHP_BINARY, '-S', '127.0.0.1:'.$port, '-t', $fx.'/www'), array(1 => array('file', '/dev/null', 'w'), 2 => array('file', '/dev/null', 'w')), $pipes);
	for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
		usleep(100000);
	}
	$GLOBALS['hurlCtx'] = array('env_url' => 'http://127.0.0.1:'.$port.'/', 'manifest' => array('env' => array('url' => 'https://ignore.example')));
	putenv('MMI_TEST_HTTP_USER=agent');
	putenv('MMI_TEST_HTTP_PASSWORD=fixture-pass');

	list($s, $files) = $hurlSuite(array('files' => array('core/tests/fixtures/hurl/scenarios'), 'setup' => 'core/tests/fixtures/hurl/setup-login.hurl'), array('record_id' => '42'));
	$labels = array();
	foreach ($s['checks'] as $c) {
		$labels[$c['label']] = $c['ok'];
	}
	check('hurl suite : setup puis un contrôle par fichier', array_keys($labels) === array('setup setup-login.hurl', 'a-public.hurl', 'b-session.hurl', 'sub/c-fails.hurl'));
	check('hurl suite : cookie du setup repris, variable du PHP passée (mode hybride)', $labels['b-session.hurl'] === true);
	check('hurl suite : le fichier en échec fait échouer la suite (verdict)', $labels['sub/c-fails.hurl'] === false && $s['ok'] === false && $s['failed'] === 1);
	check('hurl suite : l\'URL résolue (--env-url/contrat) prime sur le manifeste', $s['meta']['hurl']['url'] === 'http://127.0.0.1:'.$port && $s['meta']['hurl']['requests'] >= 2);
	check('hurl suite : le secret n\'apparaît nulle part dans le résultat', strpos(json_encode($s), 'fixture-pass') === false);

	list($s) = $hurlSuite(array('files' => 'core/tests/fixtures/hurl/scenarios/a-public.hurl', 'credentials' => false));
	check('hurl suite : scénario public sans compte (credentials: false) → vert', $s['ok'] === true && $s['passed'] === 1);

	putenv('MMI_TEST_HTTP_PASSWORD=mauvais');
	list($s) = $hurlSuite(array('files' => array('core/tests/fixtures/hurl/scenarios'), 'setup' => 'core/tests/fixtures/hurl/setup-login.hurl'));
	check('hurl suite : setup en échec → échec, scénarios non joués', $s['failed'] === 1 && count($s['checks']) === 1);

	list($s) = $hurlSuite(array('files' => array('{docroot}/../test/hurl'), 'optional' => true), array(), array('env_url' => 'http://127.0.0.1:'.$port, 'root' => $fx.'/www'));
	check('hurl suite : scénarios absents de la version testée + optional → avertissement', $s['failed'] === 0 && count($s['warnings']) === 1);
	// RM3860 : {app_major} choisit les scénarios de la version testée ; le setup donne la session.
	putenv('MMI_TEST_HTTP_PASSWORD=fixture-pass');
	$vctx = array('env_url' => 'http://127.0.0.1:'.$port, 'app_version' => '7.2.0');
	list($s) = $hurlSuite(array('files' => array('core/tests/fixtures/hurl/versions/{app_major}'), 'setup' => 'core/tests/fixtures/hurl/setup-login.hurl'), array(), $vctx);
	$labels = array();
	foreach ($s['checks'] as $c) {
		$labels[$c['label']] = $c['ok'];
	}
	check('hurl suite : {app_major} → seuls les scénarios de la version testée, session du setup', $labels === array('setup setup-login.hurl' => true, 'list.hurl' => true) && $s['ok'] === true);
	list($s) = $hurlSuite(array('files' => array('core/tests/fixtures/hurl/versions/{app_major}'), 'optional' => true), array(), array('env_url' => 'http://127.0.0.1:'.$port, 'app_version' => '9.0'));
	check('hurl suite : version sans scénarios + optional → avertissement, pas de faux vert', $s['failed'] === 0 && $s['passed'] === 0 && count($s['warnings']) === 1);
	list($s) = $hurlSuite(array('files' => array('core/tests/fixtures/hurl/inexistant')));
	check('hurl suite : fichier introuvable → échec', $s['failed'] === 1);

	putenv('MMI_TEST_HURL_BIN=/inexistant/hurl');
	list($s) = $hurlSuite(array('files' => array('core/tests/fixtures/hurl/scenarios')));
	check('hurl suite : hurl introuvable → échec, pas de faux vert', $s['failed'] === 1);
	putenv('MMI_TEST_HURL_BIN');

	putenv('MMI_TEST_HTTP_USER');
	putenv('MMI_TEST_HTTP_PASSWORD');
	proc_terminate($srv);
	proc_close($srv);
}

// RM3649 : interface web versée depuis le serveur (réglages /config, authentification OIDC).
$settings = \Mmi\TestKit\Config\ConfigService::sanitize(array(
	'ui_per_page' => 50,
	'ui_allow_user_overrides' => '1',
	'runs_max_parallel' => 4,
	'unknown' => 'x',
), \Mmi\TestKit\Config\ConfigService::ADMIN_KEYS);
check('config : éléments par page retenus', $settings['ui_per_page'] === 50);
check('config : surcharges utilisateur', $settings['ui_allow_user_overrides'] === true);
check('config : clés sans effet ou inconnues ignorées', !isset($settings['runs_max_parallel']) && !isset($settings['unknown']));
$settings = \Mmi\TestKit\Config\ConfigService::sanitize(array('ui_per_page' => 33), \Mmi\TestKit\Config\ConfigService::USER_KEYS);
check('config : taille de page hors liste refusée', $settings === array());
$adminFile = $tmp.'/admin.json';
\Mmi\TestKit\Config\ConfigService::saveAdmin(array('ui_per_page' => 100), array('admin_config_file' => $adminFile));
$applied = \Mmi\TestKit\Config\ConfigService::applyAdmin(array('ui_per_page' => 25, 'admin_config_file' => $adminFile));
check('config : surcharge admin persistée puis appliquée', $applied['ui_per_page'] === 100);
@unlink($adminFile);
$appConfig = require dirname(__DIR__).'/config/app.php';
check('config : app.php charge les défauts', isset($appConfig['ui_per_page'], $appConfig['manifest_dir']));

$_SESSION = array();
$server = $_SERVER;
putenv('MMI_TESTKIT_ADMIN_GROUPS=KB-Admin');
\Mmi\TestKit\Http\Session::set('web_auth', true);
$_SERVER['HTTP_X_REMOTE_GROUPS'] = 'KB-Admin';
unset($_SERVER['REMOTE_USER']);
check('auth : en-tête de groupes sans OIDC ignoré (pas d\'admin forgé)', \Mmi\TestKit\Http\Auth::isAdmin() === false && \Mmi\TestKit\Http\Auth::groups() === array());
check('auth : déconnexion locale sans OIDC', \Mmi\TestKit\Http\Auth::logoutUrl() === '/logout');
$_SESSION = array();
$_SERVER['REMOTE_USER'] = 'alice';
$_SERVER['SERVER_NAME'] = 'testkit.example.test';
check('auth : utilisateur OIDC reconnu', \Mmi\TestKit\Http\Auth::check() && \Mmi\TestKit\Http\Auth::user() === 'alice');
check('auth : groupe OIDC admin', \Mmi\TestKit\Http\Auth::isAdmin() === true);
$_SERVER['HTTP_X_REMOTE_GROUPS'] = 'Lecteurs';
check('auth : groupe OIDC non admin', \Mmi\TestKit\Http\Auth::isAdmin() === false);
check('auth : déconnexion OIDC vers l\'hôte servi', \Mmi\TestKit\Http\Auth::logoutUrl() === '/oidc/callback?logout='.rawurlencode('https://testkit.example.test/logged-out'));
putenv('MMI_TESTKIT_ADMIN_GROUPS');
$_SERVER = $server;
$_SESSION = array();

check('php : version simple compatible', \Mmi\TestKit\Runner::phpCompatible('7.4', '7.4.33') === true);
check('php : version simple incompatible', \Mmi\TestKit\Runner::phpCompatible('7.4', '8.5.13') === false);
check('php : 8.1 ne matche pas 8.10', \Mmi\TestKit\Runner::phpCompatible('8.1', '8.10.0') === false);
check('php : plage >=7.4 <8.2 accepte 8.1', \Mmi\TestKit\Runner::phpCompatible('>=7.4 <8.2', '8.1.0') === true);
check('php : plage >=7.4 <8.2 refuse 8.5', \Mmi\TestKit\Runner::phpCompatible('>=7.4 <8.2', '8.5.13') === false);
check('php : caret ^8.1 accepte 8.2', \Mmi\TestKit\Runner::phpCompatible('^8.1', '8.2.0') === true);
check('php : caret ^8.1 refuse 9.0', \Mmi\TestKit\Runner::phpCompatible('^8.1', '9.0.0') === false);
check('php : contrainte vide = pas de garde', \Mmi\TestKit\Runner::phpCompatible('', '8.5.13') === true);

echo $fails === 0 ? "\nTOUS LES TESTS PASSENT\n" : "\n".$fails." ÉCHEC(S)\n";
exit($fails === 0 ? 0 : 1);
