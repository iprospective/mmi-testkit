<?php
namespace Mmi\TestKit\Plugins\Dolibarr\Coverage;

use Mmi\TestKit\Http\Client;

/**
 * Récupère le HTML d'une page Dolibarr authentifiée (RM3860) : connexion par le formulaire
 * standard (jeton CSRF relu), puis GET de la page. Les identifiants viennent de l'appelant
 * (variables d'environnement côté CLI) — jamais écrits ici.
 */
class PageFetcher
{
	private $client;

	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	public function login($user, $password)
	{
		$this->client->get('/index.php');
		$token = $this->client->token('token');
		$this->client->postForm('/index.php', array(
			'token' => (string) $token,
			'actionlogin' => 'login',
			'loginfunction' => 'loginfunction',
			'username' => (string) $user,
			'password' => (string) $password,
		));
		return $this->client->isAuthenticated();
	}

	/** @return array{status:int, body:string, url:string} */
	public function fetch($page)
	{
		return $this->client->get('/'.ltrim((string) $page, '/'));
	}

	/** Version servie, lue sur la page (`DOL_VERSION` est affichée dans le titre de la page de connexion). */
	public function version()
	{
		$this->client->get('/index.php');
		return preg_match('/@\s*([0-9][0-9.]*[-\w]*)/', $this->client->lastBody, $m) ? $m[1] : null;
	}
}
