<?php
namespace Mmi\TestKit\Workflows;

use Mmi\TestKit\TestCase;

/**
 * Les tests qu'un module porte lui-même, rejoués dans la chaîne (RM3523).
 *
 * Principe du TestKit : les tests vivent au plus près du code, dans le module. Ce workflow ne les réécrit pas : il
 * exécute, sur l'instance testée, les scripts déclarés par le manifeste (`custom/<module>/<script>`) et vérifie leur
 * verdict — code de sortie 0 et, si le manifeste le dit, une ligne attendue (« OK — … »). C'est la version DÉPLOYÉE du
 * module qui est éprouvée, pas celle d'un poste de développement.
 *
 * Manifeste :
 *   - id: mmiatombox_tests
 *     class: Mmi\TestKit\Workflows\ModuleScripts
 *     module: mmiatombox
 *     scripts:
 *       - { path: scripts/test_corps.php, expect: "OK — AtomBoxCorps" }
 *       - { path: scripts/test_pont.js, runner: node, expect: "OK — pont" }
 *
 * Module absent, ou script absent (version déployée antérieure aux tests) : AVERTISSEMENT, pas succès — l'écart doit se
 * voir dans le rapport. Script en échec : échec, avec la fin de sa sortie.
 */
class ModuleScripts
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
		$module = isset($this->suite['module']) ? (string) $this->suite['module'] : '';
		if (!preg_match('/^[a-z0-9_]+$/', $module)) {
			$t->fail('module', 'suite sans champ module valide');
			return;
		}
		$dir = DOL_DOCUMENT_ROOT.'/custom/'.$module;
		if (!is_dir($dir)) {
			$t->warn('module absent', $module.' : répertoire non déployé');
			return;
		}
		$scripts = isset($this->suite['scripts']) && is_array($this->suite['scripts']) ? $this->suite['scripts'] : array();
		if (!$scripts) {
			$t->fail('scripts', $module.' : aucun script déclaré');
			return;
		}
		foreach ($scripts as $s) {
			$path = is_array($s) && isset($s['path']) ? (string) $s['path'] : (string) $s;
			// un chemin relatif au module, sans remontée : le manifeste ne désigne jamais un fichier hors du module
			if ($path === '' || strpos($path, '..') !== false || $path[0] === '/') {
				$t->fail('script', $module.' : chemin refusé ('.$path.')');
				continue;
			}
			$file = $dir.'/'.$path;
			if (!is_file($file)) {
				$t->warn($path, $module.' : script absent de la version déployée');
				continue;
			}
			$runner = is_array($s) && !empty($s['runner']) ? (string) $s['runner'] : (substr($path, -3) === '.js' ? 'node' : PHP_BINARY);
			if (!in_array(basename($runner), array('node', basename(PHP_BINARY), 'php'), true)) {
				$t->fail($path, 'exécuteur refusé : '.$runner);
				continue;
			}
			$out = array();
			$code = 0;
			exec(escapeshellarg($runner).' '.escapeshellarg($file).' 2>&1', $out, $code);
			$texte = implode("\n", $out);
			$t->check($path.' : code de sortie', $code, 0);
			if (is_array($s) && isset($s['expect'])) {
				$t->ok($path.' : '.$s['expect'], strpos($texte, (string) $s['expect']) !== false);
			}
			if ($code !== 0) {
				$t->warn($path." : fin de sortie", implode("\n", array_slice($out, -8)));
			}
		}
	}
}
