<?php
namespace Mmi\TestKit\Workflows;

use Mmi\TestKit\TestCase;

/**
 * Contrat minimal d'un module MMI sur un cœur Dolibarr.
 *
 * Vérifie le descripteur, l'activation, les droits, les menus, le setup et les
 * paramètres créés à l'activation. Les fonctionnalités métier restent couvertes
 * par les workflows dédiés ou par le catalogue Knowledge.
 */
class ModuleContract
{
	private $ctx;
	private $test;
	private $suite;

	public function __construct($ctx, TestCase $test, $suite = array())
	{
		$this->ctx = $ctx;
		$this->test = $test;
		$this->suite = is_array($suite) ? $suite : array();
	}

	public function run()
	{
		$t = $this->test;
		require_once DOL_DOCUMENT_ROOT.'/custom/mmicommon/lib/mmi_parameters.lib.php';
		$db = $this->ctx['db'];
		$module = isset($this->suite['module']) ? (string) $this->suite['module'] : '';
		if ($module === '') {
			$t->fail('module', 'suite sans champ module');
			return;
		}

		$dir = DOL_DOCUMENT_ROOT.'/custom/'.$module;
		if (!is_dir($dir)) {
			$t->warn('module absent', $module.' : répertoire non déployé');
			return;
		}
		$setup = $dir.'/admin/setup.php';
		$t->ok('setup module', is_file($setup));

		$classFile = isset($this->suite['descriptor'])
			? $dir.'/core/modules/'.$this->suite['descriptor'].'.class.php'
			: '';
		if ($classFile === '') {
			$files = glob($dir.'/core/modules/mod*.class.php');
			$classFile = $files ? $files[0] : '';
		}
		if ($classFile === '' || !is_file($classFile)) {
			$t->warn('descripteur absent', $module.' : code non déployé');
			return;
		}
		if (!is_file($classFile)) {
			return;
		}
		$class = basename($classFile, '.class.php');
		require_once $classFile;
		if (!class_exists($class)) {
			$t->fail('classe descripteur', $class);
			return;
		}
		/** @var object $m */
		$m = new $class($db);
		$constName = isset($m->const_name) ? (string) $m->const_name : 'MAIN_MODULE_'.strtoupper(preg_replace('/^mod/i', '', $class));
		$active = $this->constValue($constName);
		if ($active === null) {
			$t->warn('module inactif', $module.' : '.$constName.' absent');
			return;
		}
		$t->ok('module actif', (string) $active !== '0');

		if (!empty($m->version)) {
			$t->ok('version module renseignée', trim((string) $m->version) !== '');
		}
		if (!empty($m->rights_class) && !empty($m->rights)) {
			$res = $db->query('SELECT COUNT(*) AS c FROM '.MAIN_DB_PREFIX."rights_def WHERE module='".$db->escape($m->rights_class)."' AND entity=1");
			$row = $res ? $db->fetch_object($res) : null;
			$t->ok('droits en base', $row && (int) $row->c > 0);
		}
		if (!empty($m->menu)) {
			$classRights = !empty($m->rights_class) ? $m->rights_class : strtolower($m->name);
			$res = $db->query('SELECT COUNT(*) AS c FROM '.MAIN_DB_PREFIX."menu WHERE module='".$db->escape($classRights)."'");
			$row = $res ? $db->fetch_object($res) : null;
			$t->ok('menus en base', $row && (int) $row->c > 0);
		}

		$pf = $dir.'/core/parameters.inc.php';
		if (is_file($pf)) {
			$arrayofparameters = array();
			include $pf;
			$params = is_array($arrayofparameters) ? $arrayofparameters : array();
			$consts = mmi_parameters_to_const($params);
			foreach ($consts as $param) {
				$res = $db->query('SELECT value FROM '.MAIN_DB_PREFIX."const WHERE name='".$db->escape($param[0])."' AND entity=1");
				if (!$res || $db->fetch_object($res) === null) {
					$t->warn('paramètre absent', $param[0].' : code/activation désynchronisés');
				}
			}
		}

		if (!empty($this->suite['pages']) && is_array($this->suite['pages'])) {
			foreach ($this->suite['pages'] as $page) {
				$t->ok('page '.$page, is_file($dir.'/'.$page));
			}
		}
	}

	private function constValue($name)
	{
		$db = $this->ctx['db'];
		$res = $db->query('SELECT value FROM '.MAIN_DB_PREFIX."const WHERE name='".$db->escape($name)."' AND entity=1");
		if (!$res) {
			return null;
		}
		$row = $db->fetch_object($res);
		return $row ? (string) $row->value : null;
	}
}
