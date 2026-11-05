<?php
namespace Mmi\TestKit\Http;

/**
 * Client HTTP cURL pour les tests fonctionnels : cookies, redirections, formulaires.
 *
 * Il ne contient aucun identifiant : les credentials sont fournis par
 * l’environnement (MMI_TEST_HTTP_USER / MMI_TEST_HTTP_PASSWORD).
 */
class Client
{
	/** @var string */
	private $baseUrl;
	/** @var string */
	private $cookieFile;
	/** @var bool */
	private $insecure;
	/** @var int */
	public $lastStatus = 0;
	/** @var string */
	public $lastBody = '';
	/** @var string */
	public $lastUrl = '';
	/** @var array */
	public $lastHeaders = array();

	public function __construct($baseUrl, $insecure = false)
	{
		$this->baseUrl = rtrim((string) $baseUrl, '/');
		$this->insecure = (bool) $insecure;
		$this->cookieFile = tempnam(sys_get_temp_dir(), 'mmi-testkit-http-');
	}

	public function __destruct()
	{
		if ($this->cookieFile && is_file($this->cookieFile)) {
			@unlink($this->cookieFile);
		}
	}

	/**
	 * @param string $path
	 * @param array  $headers
	 * @return array{status: int, body: string, url: string}
	 */
	public function get($path, array $headers = array())
	{
		return $this->request('GET', $path, null, $headers);
	}

	/**
	 * @param string $path
	 * @param array  $fields
	 * @param array  $headers
	 * @return array{status: int, body: string, url: string}
	 */
	public function postForm($path, array $fields, array $headers = array())
	{
		return $this->request('POST', $path, http_build_query($fields), $headers);
	}

	/**
	 * @param string      $method
	 * @param string      $path
	 * @param string|null $body
	 * @param array       $headers
	 * @return array{status: int, body: string, url: string}
	 */
	public function request($method, $path, $body = null, array $headers = array())
	{
		$url = preg_match('#^https?://#i', $path) ? $path : $this->baseUrl.'/'.ltrim($path, '/');
		$ch = curl_init($url);
		curl_setopt_array($ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS => 8,
			CURLOPT_TIMEOUT => 25,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_COOKIEJAR => $this->cookieFile,
			CURLOPT_COOKIEFILE => $this->cookieFile,
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_HTTPHEADER => array_merge(array('Accept: text/html,application/json'), $headers),
			CURLOPT_HEADER => true,
			CURLOPT_USERAGENT => 'MMI-TestKit/1.0',
			CURLOPT_SSL_VERIFYPEER => $this->insecure ? false : true,
			CURLOPT_SSL_VERIFYHOST => $this->insecure ? 0 : 2,
		));
		if ($body !== null) {
			curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
			curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge(array('Accept: text/html,application/json', 'Content-Type: application/x-www-form-urlencoded'), $headers));
		}
		$raw = curl_exec($ch);
		$this->lastStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$this->lastUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
		$headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
		$this->lastHeaders = array();
		if (is_string($raw)) {
			$headerRaw = substr($raw, 0, $headerSize);
			$this->lastHeaders = preg_split('/\r\n/', trim($headerRaw));
			$this->lastBody = substr($raw, $headerSize);
		} else {
			$this->lastBody = '';
		}
		if ($raw === false) {
			$this->lastStatus = 0;
			$this->lastBody = curl_error($ch);
		}
		curl_close($ch);
		return array('status' => $this->lastStatus, 'body' => $this->lastBody, 'url' => $this->lastUrl);
	}

	/**
	 * Extrait un token CSRF d’un formulaire HTML.
	 *
	 * @param string $name
	 * @return string|null
	 */
	public function token($name = 'token')
	{
		$pattern = '/<input[^>]+name=["\']'.preg_quote($name, '/').'["\'][^>]+value=["\']([^"\']+)["\']/i';
		if (preg_match($pattern, $this->lastBody, $m)) {
			return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
		}
		$pattern = '/<input[^>]+value=["\']([^"\']+)["\'][^>]+name=["\']'.preg_quote($name, '/').'["\']/i';
		return preg_match($pattern, $this->lastBody, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : null;
	}

	/**
	 * Indique si le HTML ressemble à la page de connexion Dolibarr.
	 *
	 * @return bool
	 */
	public function isLoginPage()
	{
		// Certaines pages authentifiées contiennent aussi un lien de print avec
		// actionlogin : ne pas confondre avec le formulaire de connexion.
		if (strpos($this->lastBody, 'logout.php') !== false) {
			return false;
		}
		return strpos($this->lastBody, '<form id="login"') !== false
			|| strpos($this->lastBody, 'name="password"') !== false;
	}

	/**
	 * Indique si la session semble authentifiée (lien de déconnexion ou menu).
	 *
	 * @return bool
	 */
	public function isAuthenticated()
	{
		return !$this->isLoginPage()
			&& (strpos($this->lastBody, 'logout.php') !== false
				|| strpos($this->lastBody, 'mainmenu=home') !== false
				|| strpos($this->lastBody, 'id="mainmenua"') !== false);
	}
}
