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
$bin = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/mmi-test');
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
check('liste : tailles de page lues depuis <option name>', $ids('limit') === array('10', '25'));

echo $fails === 0 ? "\nTOUS LES TESTS PASSENT\n" : "\n".$fails." ÉCHEC(S)\n";
exit($fails === 0 ? 0 : 1);
