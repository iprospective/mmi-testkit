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

echo $fails === 0 ? "\nTOUS LES TESTS PASSENT\n" : "\n".$fails." ÉCHEC(S)\n";
exit($fails === 0 ? 0 : 1);
