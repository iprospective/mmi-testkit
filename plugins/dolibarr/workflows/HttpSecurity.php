<?php
namespace Mmi\TestKit\Workflows;

use Mmi\TestKit\Http\Client;
use Mmi\TestKit\TestCase;

/**
 * Tests HTTP de la page de connexion et du jeton CSRF Dolibarr.
 *
 * Nécessite MMI_TEST_HTTP_USER et MMI_TEST_HTTP_PASSWORD. Sans credentials,
 * la suite est explicitement ignorée par un warning : aucun faux vert.
 */
class HttpSecurity
{
	private $ctx;
	private $test;

	public function __construct($ctx, TestCase $test, $suite = array())
	{
		$this->ctx = $ctx;
		$this->test = $test;
	}

	public function run()
	{
		$t = $this->test;
		$manifest = isset($this->ctx['manifest']) ? $this->ctx['manifest'] : array();
		$url = isset($manifest['env']['url']) ? (string) $manifest['env']['url'] : '';
		$user = (string) getenv('MMI_TEST_HTTP_USER');
		$pass = (string) getenv('MMI_TEST_HTTP_PASSWORD');
		if ($url === '') {
			$t->fail('URL HTTP', 'env.url absent du manifeste');
			return;
		}
		if ($user === '' || $pass === '') {
			$t->warn('HTTP ignoré', 'MMI_TEST_HTTP_USER / MMI_TEST_HTTP_PASSWORD non définis');
			return;
		}

		$c = new Client($url);
		$c->get('/index.php');
		$t->check('page de connexion accessible', $c->lastStatus, 200);
		$token = $c->token();
		$t->ok('token CSRF présent', is_string($token) && strlen($token) >= 16);

		// Sans token valide, la session ne doit pas être ouverte.
		$c->postForm('/index.php', array(
			'token' => 'invalid-csrf-token',
			'actionlogin' => 'login',
			'loginfunction' => 'loginfunction',
			'username' => $user,
			'password' => $pass,
			'tz' => '0',
		));
		$t->check('login avec token invalide refusé', $c->isAuthenticated(), false);

		// Nouvelle session, token valide.
		$c = new Client($url);
		$c->get('/index.php');
		$token = $c->token();
		$t->ok('token CSRF relu', is_string($token) && strlen($token) >= 16);
		$c->postForm('/index.php', array(
			'token' => $token,
			'actionlogin' => 'login',
			'loginfunction' => 'loginfunction',
			'username' => $user,
			'password' => $pass,
			'tz' => '0',
		));
		$t->ok('login avec token valide', $c->isAuthenticated());

		$c->get('/index.php?mainmenu=home');
		$t->ok('page authentifiée accessible', $c->isAuthenticated());
	}
}
