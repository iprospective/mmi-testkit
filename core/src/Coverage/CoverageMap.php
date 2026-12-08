<?php
namespace Mmi\TestKit\Coverage;

/**
 * Carte de couverture d'une page (ou d'un écran) d'un outil — format GÉNÉRIQUE (RM3860).
 *
 * Le cœur ne connaît aucun outil : un extracteur de plugin (Dolibarr, PrestaShop…) remplit
 * la carte avec ce qu'une page offre à l'utilisateur ; la couverture (quels tests touchent
 * quel élément) viendra la compléter. Un élément est identifié de façon stable par
 * `<kind>:<id>` pour que deux cartes (deux versions) se comparent.
 *
 * Types d'éléments (`kind`) :
 *   sort        tri d'une colonne         (id = champ de tri)
 *   filter      filtre de recherche       (id = nom du paramètre ; type text|select|multiselect|checkbox)
 *   column      colonne affichable        (id = clé du champ ; visible par défaut ou non)
 *   mass_action action de masse           (id = valeur de l'action)
 *   button      bouton / lien d'action    (id = cible normalisée)
 *   limit       taille de page            (id = valeur)
 */
class CoverageMap
{
	const SCHEMA = 1;

	const KINDS = array('sort', 'filter', 'column', 'mass_action', 'button', 'limit');

	private $meta;
	private $elements = array();

	public function __construct($tool, $page, array $meta = array())
	{
		$this->meta = array_merge(array('schema' => self::SCHEMA, 'tool' => (string) $tool, 'page' => (string) $page), $meta);
	}

	/**
	 * Ajoute un élément. Un même `<kind>:<id>` n'est gardé qu'une fois (le premier vu) :
	 * une page répète souvent un lien (en-tête + pied), ce n'est qu'un élément à tester.
	 */
	public function add($kind, $id, $label = '', array $data = array())
	{
		if (!in_array($kind, self::KINDS, true)) {
			throw new \InvalidArgumentException('kind inconnu : '.$kind);
		}
		$id = trim((string) $id);
		if ($id === '') {
			return false;
		}
		$key = $kind.':'.$id;
		if (isset($this->elements[$key])) {
			return false;
		}
		$this->elements[$key] = array_merge(array('kind' => $kind, 'id' => $id, 'label' => self::clean($label)), $data);
		return true;
	}

	public function elements($kind = null)
	{
		if ($kind === null) {
			return array_values($this->elements);
		}
		return array_values(array_filter($this->elements, function ($e) use ($kind) {
			return $e['kind'] === $kind;
		}));
	}

	public function has($kind, $id)
	{
		return isset($this->elements[$kind.':'.$id]);
	}

	/** Compte par type, dans l'ordre de KINDS (les types absents valent 0). */
	public function counts()
	{
		$c = array_fill_keys(self::KINDS, 0);
		foreach ($this->elements as $e) {
			$c[$e['kind']]++;
		}
		return $c;
	}

	public function toArray()
	{
		return array_merge($this->meta, array('counts' => $this->counts(), 'elements' => $this->elements()));
	}

	/**
	 * Relit une carte écrite par toArray() (JSON commité) : régénérer ses scénarios sans recette. Les libellés sont
	 * repris tels quels (déjà nettoyés à l'extraction) ; les comptes sont recalculés.
	 *
	 * @param array $data
	 * @return self
	 */
	public static function fromArray(array $data)
	{
		if (!isset($data['tool'], $data['page']) || !isset($data['elements']) || !is_array($data['elements'])) {
			throw new \InvalidArgumentException('carte invalide : tool, page et elements requis');
		}
		$meta = $data;
		unset($meta['schema'], $meta['tool'], $meta['page'], $meta['counts'], $meta['elements']);
		$map = new self($data['tool'], $data['page'], $meta);
		foreach ($data['elements'] as $e) {
			if (!isset($e['kind'], $e['id']) || !in_array($e['kind'], self::KINDS, true) || trim((string) $e['id']) === '') {
				throw new \InvalidArgumentException('élément de carte invalide : '.json_encode($e));
			}
			$key = $e['kind'].':'.trim((string) $e['id']);
			if (!isset($map->elements[$key])) {
				$map->elements[$key] = $e;
			}
		}
		return $map;
	}

	/** Libellé lisible : entités décodées, espaces normalisés. */
	public static function clean($text)
	{
		$text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		return trim(preg_replace('/\s+/u', ' ', $text));
	}
}
