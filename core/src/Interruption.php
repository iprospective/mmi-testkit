<?php
namespace Mmi\TestKit;

/**
 * Un run qui s'arrête avant sa fin doit ÉCHOUER, avec un rapport (RM3837).
 *
 * Une dépendance qui meurt en plein run — TCPDF qui ne peut pas écrire son PDF appelle `die` — arrête PHP avec le
 * code 0 : sans garde, le job CI « réussit » et le dossier de rapports reste vide (constaté le 25/11). Armé avant le
 * run, ce gardien attend la fin normale ; s'il ne la voit pas, il range un rapport « interrupted » (avec la suite
 * en cours) dans l'historique de l'env, et sort en code 2.
 */
class Interruption
{
	/** @var bool */
	private static $armed = false;
	/** @var bool */
	private static $done = false;
	/** @var string */
	private static $current = '';
	/** @var array */
	private static $base = array();
	/** @var HistoryStore|null */
	private static $store = null;
	/** @var string */
	private static $reportFile = '';

	/**
	 * @param HistoryStore $store
	 * @param array        $base  champs connus avant le run : env, run_id, task, site, dolibarr_root
	 * @param string       $reportFile --report, s'il est demandé
	 */
	public static function arm(HistoryStore $store, array $base, $reportFile = '')
	{
		self::$store = $store;
		self::$base = $base;
		self::$reportFile = (string) $reportFile;
		self::$done = false;
		self::$current = '';
		if (!self::$armed) {
			register_shutdown_function(array(__CLASS__, 'onShutdown'));
			self::$armed = true;
		}
	}

	/** La suite qui commence : c'est elle qu'on nommera si le run meurt. */
	public static function suite($id)
	{
		self::$current = (string) $id;
	}

	/** Le run est allé au bout : le gardien se tait. */
	public static function done()
	{
		self::$done = true;
	}

	/** @return array le rapport d'un run interrompu */
	public static function report()
	{
		$b = self::$base;
		return array(
			'schema' => 1,
			'run_id' => isset($b['run_id']) && $b['run_id'] !== '' ? $b['run_id'] : date('Ymd-His').'-interrupted-'.substr(uniqid('', true), -4),
			'task' => isset($b['task']) ? $b['task'] : 'RM0',
			'env' => isset($b['env']) ? $b['env'] : 'unknown',
			'plugin' => 'dolibarr',
			'status' => 'interrupted',
			'interrupted_in' => self::$current,
			'date' => date('c'),
			'site' => isset($b['site']) ? $b['site'] : '',
			'php' => PHP_VERSION,
			'dolibarr_root' => isset($b['dolibarr_root']) ? $b['dolibarr_root'] : '',
			'code' => array('commit' => '', 'branch' => ''),
			'checks' => array('total' => 0, 'passed' => 0, 'failed' => 1, 'warnings' => 0),
			'suites' => array(),
			'summary' => array('suites' => 0, 'checks' => 0, 'passed' => 0, 'failed' => 1, 'warnings' => 0, 'ok' => false),
		);
	}

	public static function onShutdown()
	{
		if (self::$done || self::$store === null) {
			return;
		}
		$r = self::report();
		try {
			$file = self::$store->save($r);
			if (self::$reportFile !== '') {
				@mkdir(dirname(self::$reportFile), 0777, true);
				file_put_contents(self::$reportFile, json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
			}
		} catch (\Throwable $e) {
			$file = '(non écrit : '.$e->getMessage().')';
		}
		fwrite(STDERR, "\nINTERROMPU : le run s'est arrêté avant sa fin".(self::$current !== '' ? ' pendant la suite « '.self::$current.' »' : '')
			." — rapport : ".$file."\n");
		exit(2);
	}
}
