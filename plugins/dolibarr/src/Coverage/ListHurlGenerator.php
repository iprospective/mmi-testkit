<?php
namespace Mmi\TestKit\Plugins\Dolibarr\Coverage;

use Mmi\TestKit\Coverage\CoverageMap;

/**
 * Générateur de scénario Hurl d'une page de liste Dolibarr, à partir de SA carte (RM3860, étape 3).
 *
 * Le scénario ne porte que sur ce que la carte de CETTE version contient : les tests à faire
 * sur une version découlent de ce qui y existe (un tri, un filtre, un bouton qui apparaît ou
 * disparaît d'une version à l'autre change le scénario de cette version, et lui seul).
 *
 * Ce qu'il vérifie, sans jeu de données dédié (robustesse, pas exactitude des résultats) :
 *   - la page se charge, chaque tri dans les deux sens, chaque bouton de titre : HTTP 200, aucune
 *     erreur PHP rendue, aucune erreur SQL (DB_ERROR, HTTP 202), aucun bloc d'erreur Dolibarr ;
 *   - chaque filtre : la valeur saisie est réaffichée ; puis un CLIC sur un tri — le lien porte
 *     le filtre et la page triée l'affiche toujours (bugs « filtre perdu après tri »).
 * L'exactitude des tris et des filtres demande un jeu de données : scénarios écrits à la main.
 *
 * Pas de connexion dans le scénario : il se joue comme suite `type: hurl` de mmi-test (RM3857), dont le `setup`
 * (plugins/dolibarr/hurl/session/login.hurl) pose le cookie de session. Une session perdue fait échouer chaque requête
 * (contrôle « pas de formulaire de connexion »).
 */
class ListHurlGenerator
{
	/** Champs de date décomposés (jour/mois/année…) : pas de valeur générique sûre, hors génération v1. */
	const SKIP_FILTER = '/(day|month|year|hour|min|sec)$/';

	public function generate(CoverageMap $map)
	{
		$d = $map->toArray();
		$page = $d['page'];
		$out = array();
		$out[] = '# GÉNÉRÉ par mmi-coverage (RM3860) depuis la carte de '.$page.' — Dolibarr '.(isset($d['version']) ? $d['version'] : '?');
		$out[] = '# Ne pas éditer : régénérer. Compte : '.json_encode($d['counts']);
		$out[] = '# Se joue en suite `type: hurl` (plugins/dolibarr/manifests/coverage-lists.yml) : la session vient du';
		$out[] = '# `setup` plugins/dolibarr/hurl/session/login.hurl, ce scénario ne se connecte pas lui-même.';
		$out[] = '';
		$out[] = '# Page de base';
		$out[] = 'GET {{base_url}}/'.$page;
		$out[] = $this->ok();

		$sorts = $map->elements('sort');
		foreach ($sorts as $s) {
			foreach (array('asc', 'desc') as $dir) {
				$out[] = '# Tri '.$s['id'].' '.$dir.' — '.$s['label'];
				$out[] = 'GET {{base_url}}/'.$page.'?'.http_build_query(array('sortfield' => $s['id'], 'sortorder' => $dir));
				$out[] = $this->ok();
			}
		}

		$skipped = array();
		// v1 : pas de valeur générique sûre pour une date (jour/mois/année) ni pour un opérateur
		// (n'a de sens qu'avec une catégorie choisie) — listés en tête du scénario comme non testés.
		foreach ($map->elements('filter') as $f) {
			$value = $this->value($f);
			if ($value === null || in_array($f['type'], array('date', 'operator'), true) || preg_match(self::SKIP_FILTER, $f['id'])) {
				$skipped[] = $f['id'];
				continue;
			}
			$param = $f['type'] === 'multiselect' ? $f['id'].'[]' : $f['id'];
			$out[] = '# Filtre '.$f['id'].' ('.$f['type'].') = '.$value;
			$out[] = 'GET {{base_url}}/'.$page.'?'.str_replace(array('%5B', '%5D'), array('%5B', '%5D'), http_build_query(array($param => $value)));
			$out[] = $this->ok(array($this->kept($f, $value)), $sorts ? 'sort_link' : null);
			if ($sorts) {
				$out[] = '# … puis clic sur un tri : le filtre '.$f['id'].' doit survivre';
				$out[] = 'GET {{base_url}}{{sort_link}}';
				$out[] = $this->ok(array(
					$this->kept($f, $value),
					'xpath "string((//th//a[contains(@href,\'sortfield=\')])[1]/@href)" contains "'.$f['id'].'"',
				));
			}
		}
		if ($skipped) {
			array_splice($out, 2, 0, array('# Filtres non générés (date décomposée ou sans valeur) : '.implode(', ', $skipped)));
		}

		$unsafe = array();
		foreach ($map->elements('button') as $b) {
			// Un bouton javascript, ou qui déclenche une action (autre que l'ouverture d'un formulaire de
			// création), n'est pas cliqué.
			// `javascript:` dans l'id : carte extraite avant que l'extracteur ne marque ces boutons (js) — jamais appelé.
			if (!empty($b['js']) || stripos($b['id'], 'javascript:') !== false || preg_match('/[?&]action=(?!create\b)/', $b['id'])) {
				$unsafe[] = $b['id'];
				continue;
			}
			$out[] = '# Bouton '.$b['label'];
			$out[] = 'GET {{base_url}}/'.ltrim($b['id'], '/');
			$out[] = $this->ok();
		}
		if ($unsafe) {
			array_splice($out, 2, 0, array('# Boutons non cliqués (action à effet) : '.implode(', ', $unsafe)));
		}
		return implode("\n", $out)."\n";
	}

	/** Contrôles communs : 200 (une erreur SQL répond 202), pas d'erreur PHP/SQL/Dolibarr, session ouverte. */
	private function ok(array $extra = array(), $captureSort = null)
	{
		$lines = array(
			'HTTP 200',
			'[Asserts]',
			'body not contains "xdebug-error"',
			'body not contains "DB_ERROR"',
			'body not matches /<b>(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>:/',
			// Bloc d'erreur NON VIDE : la v25 pose un `div.error` vide (fenêtre modale) sur certaines pages.
			'xpath "count(//div[contains(concat(\' \',normalize-space(@class),\' \'),\' error \')][normalize-space()!=\'\'])" == 0',
			'xpath "count(//input[@name=\'actionlogin\'])" == 0',
		);
		$lines = array_merge($lines, $extra);
		if ($captureSort) {
			$lines[] = '[Captures]';
			$lines[] = $captureSort.': xpath "string((//th//a[contains(@href,\'sortfield=\')])[1]/@href)"';
		}
		return implode("\n", $lines)."\n";
	}

	/** Valeur de test générique d'un filtre, selon son type. */
	private function value(array $f)
	{
		switch ($f['type']) {
			case 'date':
			case 'operator':
				return null;
			case 'checkbox':
				return isset($f['value']) && $f['value'] !== '' ? (string) $f['value'] : 'on';
			case 'select':
			case 'multiselect':
				foreach ((array) (isset($f['values']) ? $f['values'] : array()) as $v) {
					// -1/-2 : « tous » / « aucun » ; 0 : très souvent l'option vide d'un sélecteur d'objet.
					if ($v !== '' && $v !== '-1' && $v !== '-2' && $v !== '0') {
						return (string) $v;
					}
				}
				return null;
			case 'text':
			case 'search':
				// « 1 » survit aux champs numériques (un id, une ref chiffrée) comme aux champs texte.
				return '1';
			default:
				return null;
		}
	}

	/** Assertion « le filtre est toujours affiché avec sa valeur ». */
	private function kept(array $f, $value)
	{
		$n = $f['id'];
		switch ($f['type']) {
			case 'checkbox':
				return 'xpath "count(//input[@name=\''.$n.'\'][@checked])" >= 1';
			case 'select':
				return 'xpath "count(//select[@name=\''.$n.'\']/option[@selected and @value=\''.$value.'\'])" >= 1';
			case 'multiselect':
				return 'xpath "count(//select[@name=\''.$n.'[]\']/option[@selected and @value=\''.$value.'\'])" >= 1';
			default:
				return 'xpath "string((//input[@name=\''.$n.'\'])[1]/@value)" == "'.$value.'"';
		}
	}
}
