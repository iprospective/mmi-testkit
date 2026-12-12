<?php
namespace Mmi\TestKit\Plugins\Dolibarr\Coverage;

use Mmi\TestKit\Coverage\CoverageMap;

/**
 * Extracteur Dolibarr — page de LISTE (RM3860, étape 1).
 *
 * Lit le HTML rendu d'une liste standard Dolibarr (`htdocs/<module>/list.php`, gabarit
 * commun : formulaire `searchFormList`, titres triables, ligne de filtres, sélecteur de
 * colonnes, actions de masse, boutons de titre) et en dresse la carte : ce que la page
 * offre à l'utilisateur, élément par élément.
 *
 * On lit le HTML et non le source PHP : c'est ce que l'utilisateur voit, sur la version
 * et la configuration réellement servies (modules actifs, droits du compte).
 */
class ListPageExtractor
{
	/**
	 * @param string $html  HTML de la page de liste
	 * @param string $page  chemin de la page (ex. societe/list.php)
	 * @param array  $meta  métadonnées ajoutées à la carte (version, url…)
	 */
	public function extract($html, $page, array $meta = array())
	{
		$map = new CoverageMap('dolibarr', $page, $meta);
		$dom = new \DOMDocument();
		$prev = libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
		libxml_clear_errors();
		libxml_use_internal_errors($prev);
		$xp = new \DOMXPath($dom);

		$this->sorts($xp, $map);
		$this->filters($xp, $map);
		$this->columns($xp, $map);
		$this->massActions($xp, $map);
		$this->buttons($xp, $map, $page);
		$this->limits($xp, $map);
		return $map;
	}

	/** Titres de colonnes triables : lien portant `sortfield=`. */
	private function sorts(\DOMXPath $xp, CoverageMap $map)
	{
		foreach ($xp->query('//th//a[contains(@href, "sortfield=")]') as $a) {
			$q = $this->query($a->getAttribute('href'));
			if (!empty($q['sortfield'])) {
				$map->add('sort', $q['sortfield'], $a->textContent);
			}
		}
	}

	/** Filtres : champs `search_*` du formulaire de liste. */
	private function filters(\DOMXPath $xp, CoverageMap $map)
	{
		foreach ($xp->query('//form[@id="searchFormList"]//*[self::input or self::select][starts-with(@name, "search_")]') as $el) {
			$name = $el->getAttribute('name');
			$type = $el->nodeName === 'select' ? ($el->hasAttribute('multiple') ? 'multiselect' : 'select') : ($el->getAttribute('type') ?: 'text');
			if ($type === 'hidden') {
				continue;
			}
			$base = preg_replace('/(\[\])?$/', '', $name);
			// Les widgets multiselect de Dolibarr doublent le champ (`<x>_multiselect`) : un seul filtre.
			if (substr($base, -12) === '_multiselect') {
				continue;
			}
			$data = array('type' => $type);
			if ($type === 'checkbox') {
				// Valeur réellement envoyée par la case (« late », « 1 »…) ; sans attribut, le navigateur envoie « on ».
				$data['value'] = $el->hasAttribute('value') ? $el->getAttribute('value') : 'on';
			}
			if ($el->nodeName === 'select') {
				$values = array();
				foreach ($xp->query('.//option', $el) as $opt) {
					$v = $opt->getAttribute('value');
					if ($v !== '' && $v !== '-1') {
						$values[] = $v;
					}
				}
				$data['values'] = $values;
			}
			if ($el->nodeName === 'input' && ($this->isDateField($xp, $base) || preg_match('/(^|\s)(datepicker|date)/', (string) $el->getAttribute('class')))) {
				$data['type'] = 'date';
			} elseif (preg_match('/_operator$/', $base)) {
				$data['type'] = 'operator';
			}
			$label = $el->getAttribute('title') ?: $el->getAttribute('placeholder');
			$map->add('filter', $base, $label, $data);
		}
	}

	/** Un filtre de date Dolibarr est un texte doublé de champs `<nom>day|month|year`. */
	private function isDateField(\DOMXPath $xp, $name)
	{
		return $xp->query('//input[@name="'.$name.'day" or @name="'.$name.'month" or @name="'.$name.'year"]')->length > 0;
	}

	/** Colonnes affichables : cases du sélecteur de colonnes (`checkbox<champ>`). */
	private function columns(\DOMXPath $xp, CoverageMap $map)
	{
		foreach ($xp->query('//input[@type="checkbox"][starts-with(@id, "checkbox")][@value]') as $cb) {
			$id = $cb->getAttribute('id');
			if ($id === 'checkforselects') {
				continue;
			}
			$label = '';
			foreach ($xp->query('//label[@for="'.$id.'"]') as $l) {
				$label = $l->textContent;
				break;
			}
			$map->add('column', $cb->getAttribute('value'), $label, array('visible' => $cb->hasAttribute('checked')));
		}
	}

	/** Actions de masse : options du sélecteur `massaction`. */
	private function massActions(\DOMXPath $xp, CoverageMap $map)
	{
		foreach ($xp->query('//select[@name="massaction"]/option') as $opt) {
			$v = $opt->getAttribute('value');
			if ($v === '' || $v === '0' || $v === '-1') {
				continue;
			}
			$map->add('mass_action', $v, $opt->getAttribute('data-html') ?: $opt->textContent);
		}
	}

	/** Boutons de titre (`btnTitle`) : nouvel objet, modes d'affichage, liens vers d'autres vues. */
	private function buttons(\DOMXPath $xp, CoverageMap $map, $page)
	{
		foreach ($xp->query('//a[contains(concat(" ", normalize-space(@class), " "), " btnTitle ")]') as $a) {
			$href = $a->getAttribute('href');
			if ($href === '' || $href === '#') {
				continue;
			}
			$label = $a->getAttribute('title') ?: $a->textContent;
			if (stripos(ltrim($href), 'javascript:') === 0) {
				// Bouton piloté par javascript (formulaire à déplier…) : recensé, hors de portée de Hurl.
				$map->add('button', 'js:'.CoverageMap::clean($label), $label, array('js' => true));
				continue;
			}
			$href = $this->absolute(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $page);
			$map->add('button', $this->target($href), $label, array('href' => $href));
		}
	}

	/** Tailles de page proposées (`limit`). */
	private function limits(\DOMXPath $xp, CoverageMap $map)
	{
		foreach ($xp->query('//select[@name="limit"]/option') as $opt) {
			// Dolibarr écrit `<option name="10">10</option>`, sans `value` : la valeur est alors le texte.
			$v = $opt->hasAttribute('value') ? $opt->getAttribute('value') : trim($opt->textContent);
			$map->add('limit', $v, $opt->textContent);
		}
	}

	/** Chemin absolu (depuis la racine de l'appli) d'un href relatif à la page. */
	private function absolute($href, $page)
	{
		if ($href === '' || $href[0] === '/' || preg_match('#^[a-z]+://#i', $href)) {
			return $href;
		}
		$dir = trim(dirname('/'.ltrim($page, '/')), '/');
		return '/'.($dir !== '' && $dir !== '.' ? $dir.'/' : '').$href;
	}

	private function query($href)
	{
		$href = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$q = array();
		parse_str((string) parse_url($href, PHP_URL_QUERY), $q);
		return $q;
	}

	/**
	 * Identifiant stable d'un bouton : le chemin, plus les seuls paramètres qui changent
	 * l'action (`action`, `mode`, `type`) — pas le contexte (`contextpage`, filtres en cours).
	 */
	private function target($href)
	{
		$href = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$path = ltrim((string) parse_url($href, PHP_URL_PATH), '/');
		$q = $this->query($href);
		$keep = array_intersect_key($q, array_flip(array('action', 'mode', 'type')));
		ksort($keep);
		return $path.($keep ? '?'.http_build_query($keep) : '');
	}
}
