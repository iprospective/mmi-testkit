<?php
namespace Mmi\TestKit\Fixtures;

/**
 * Lecture de la base de recette HORS de la transaction du Runner (RM3857).
 *
 * Le Runner travaille dans une transaction annulée à la fin ; ce que le serveur web écrit (parcours HTTP, scénarios
 * Hurl) est commité par une autre connexion et reste invisible à cette transaction. Pour vérifier l'état final d'un
 * parcours web, on lit donc par une connexion à part, en autocommit — chaque requête voit le dernier état commité.
 */
class CommittedDb
{
	/** @var \mysqli|null */
	private $db;
	/** @var string */
	public $prefix;
	/** @var string */
	public $error = '';

	public function __construct()
	{
		global $dolibarr_main_db_host, $dolibarr_main_db_user, $dolibarr_main_db_pass, $dolibarr_main_db_name, $dolibarr_main_db_port, $dolibarr_main_db_prefix;
		$this->prefix = isset($dolibarr_main_db_prefix) && $dolibarr_main_db_prefix !== '' ? (string) $dolibarr_main_db_prefix : 'llx_';
		mysqli_report(MYSQLI_REPORT_OFF);
		$db = new \mysqli((string) $dolibarr_main_db_host, (string) $dolibarr_main_db_user, (string) $dolibarr_main_db_pass, (string) $dolibarr_main_db_name, (int) $dolibarr_main_db_port);
		if ($db->connect_errno) {
			$this->error = (string) $db->connect_error;
			return;
		}
		$db->set_charset('utf8mb4');
		$this->db = $db;
	}

	/**
	 * @return bool
	 */
	public function ok()
	{
		return $this->db !== null;
	}

	/**
	 * Première colonne de la première ligne, null si aucune ligne ou erreur (voir $error).
	 *
	 * @param string $sql
	 * @return mixed
	 */
	public function scalar($sql)
	{
		if ($this->db === null) {
			return null;
		}
		$res = $this->db->query($sql);
		if (!$res) {
			$this->error = $this->db->error;
			return null;
		}
		$row = $res->fetch_row();
		$res->free();
		return $row ? $row[0] : null;
	}

	/**
	 * @param string $value
	 * @return string
	 */
	public function escape($value)
	{
		return $this->db !== null ? $this->db->real_escape_string((string) $value) : addslashes((string) $value);
	}

	public function close()
	{
		if ($this->db !== null) {
			$this->db->close();
			$this->db = null;
		}
	}
}
