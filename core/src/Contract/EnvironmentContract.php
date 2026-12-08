<?php
namespace Mmi\TestKit\Contract;

/**
 * Contrat d'environnement PM -> TestKit (schema 1).
 *
 * PM reste la source de vérité : cette classe lit uniquement le document.
 */
class EnvironmentContract
{
	/** @var array */
	private $data;

	/**
	 * @param array $data
	 */
	private function __construct(array $data)
	{
		$this->data = $data;
	}

	/**
	 * @param string $file
	 * @return self
	 */
	public static function load($file)
	{
		if (!is_file($file)) {
			throw new \RuntimeException('Contrat d’environnement introuvable : '.$file);
		}
		$content = file_get_contents($file);
		if ($content === false) {
			throw new \RuntimeException('Lecture impossible : '.$file);
		}

		$data = null;
		if (preg_match('/\.json$/i', $file)) {
			$data = json_decode($content, true);
		} elseif (function_exists('yaml_parse')) {
			$data = yaml_parse($content);
		} elseif (class_exists('Symfony\\Component\\Yaml\\Yaml')) {
			$data = \Symfony\Component\Yaml\Yaml::parse($content);
		}
		if (!is_array($data)) {
			throw new \RuntimeException('Contrat d’environnement invalide (YAML/JSON attendu) : '.$file);
		}

		self::validate($data);
		return new self($data);
	}

	/**
	 * @param array $data
	 * @return void
	 */
	private static function validate(array $data)
	{
		if (!isset($data['schema']) || (int) $data['schema'] !== 1) {
			throw new \RuntimeException('Contrat d’environnement : schema 1 attendu');
		}
		if (empty($data['project']) || !is_string($data['project'])) {
			throw new \RuntimeException('Contrat d’environnement : project manquant');
		}
		if (empty($data['env']) || !is_array($data['env'])) {
			throw new \RuntimeException('Contrat d’environnement : env manquant');
		}
		$env = $data['env'];
		foreach (array('name', 'kind', 'tool', 'url', 'docroot', 'php', 'credentials_ref', 'capabilities') as $key) {
			if (!isset($env[$key])) {
				throw new \RuntimeException('Contrat d’environnement : env.'.$key.' manquant');
			}
		}
		if ($env['kind'] !== 'recette') {
			throw new \RuntimeException('Refus : l’environnement n’est pas marqué recette');
		}
		if (strpos((string) $env['credentials_ref'], 'vault://') !== 0) {
			throw new \RuntimeException('Contrat d’environnement : credentials_ref doit être une référence vault://');
		}
		if (!is_array($env['capabilities'])) {
			throw new \RuntimeException('Contrat d’environnement : capabilities doit être une liste');
		}
	}

	/**
	 * @return string
	 */
	public function name()
	{
		return (string) $this->data['env']['name'];
	}

	/**
	 * URL de l'env testé (RM3846/RM3857) : c'est elle que visent les suites HTTP, pas celle écrite dans le manifeste.
	 *
	 * @return string
	 */
	public function url()
	{
		return (string) $this->data['env']['url'];
	}

	/**
	 * @return string
	 */
	public function docroot()
	{
		return (string) $this->data['env']['docroot'];
	}

	/**
	 * @return string
	 */
	public function php()
	{
		return (string) $this->data['env']['php'];
	}

	/**
	 * @return string
	 */
	public function tool()
	{
		return (string) $this->data['env']['tool'];
	}

	/**
	 * @return string
	 */
	public function knowledgeCommit()
	{
		return isset($this->data['env']['knowledge_commit']) ? (string) $this->data['env']['knowledge_commit'] : '';
	}

	/**
	 * @return array
	 */
	public function data()
	{
		return $this->data;
	}
}
