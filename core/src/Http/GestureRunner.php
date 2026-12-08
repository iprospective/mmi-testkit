<?php
namespace Mmi\TestKit\Http;

/**
 * Exécuteur de workflows HTTP déterministes.
 *
 * @deprecated RM3857 — écrire les parcours en Hurl (docs/hurl.md) ; retrait après une campagne de non-régression.
 *
 * Gestes : get, post, csrf_retrieve, expect_status, expect_text, expect_redirect.
 * Aucun LLM n'intervient à l'exécution.
 */
class GestureRunner
{
	/** @var Client */
	private $client;
	/** @var array */
	private $vars;
	/** @var array */
	public $checks = array();

	public function __construct(Client $client, array $vars = array())
	{
		$this->client = $client;
		$this->vars = $vars;
	}

	public function run(array $steps)
	{
		foreach ($steps as $step) {
			$this->step($step);
		}
		return $this->checks;
	}

	private function value($value)
	{
		if (is_array($value)) {
			$out = array();
			foreach ($value as $k => $v) {
				$out[$k] = $this->value($v);
			}
			return $out;
		}
		return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', function ($m) {
			return isset($this->vars[$m[1]]) ? (string) $this->vars[$m[1]] : '';
		}, (string) $value);
	}

	private function check($label, $ok, $got = null, $want = null)
	{
		$this->checks[] = array('label' => $label, 'ok' => (bool) $ok, 'got' => $got, 'want' => $want);
	}

	private function step(array $step)
	{
		$gesture = isset($step['gesture']) ? (string) $step['gesture'] : '';
		switch ($gesture) {
			case 'get':
				$path = $this->value(isset($step['path']) ? $step['path'] : '/');
				$this->client->get($path);
				$this->status($step, 'GET '.$path);
				break;
			case 'post':
				$path = $this->value(isset($step['path']) ? $step['path'] : '/');
				$data = $this->value(isset($step['data']) && is_array($step['data']) ? $step['data'] : array());
				if (!empty($step['csrf'])) {
					$name = isset($step['csrf_field']) ? (string) $step['csrf_field'] : 'token';
					$data[$name] = isset($this->vars[$step['csrf']]) ? $this->vars[$step['csrf']] : '';
				}
				$this->client->postForm($path, $data);
				$this->status($step, 'POST '.$path);
				break;
			case 'csrf_retrieve':
				$field = isset($step['field']) ? (string) $step['field'] : 'token';
				$as = isset($step['as']) ? (string) $step['as'] : 'csrf';
				$token = $this->client->token($field);
				$this->vars[$as] = $token ?: '';
				$this->check('csrf '.$field, is_string($token) && strlen($token) >= 8, $token, 'token');
				break;
			case 'login':
				$path = $this->value(isset($step['path']) ? $step['path'] : '/');
				$this->client->get($path);
				$data = $this->value(isset($step['data']) && is_array($step['data']) ? $step['data'] : array());
				$userField = isset($step['username_field']) ? (string) $step['username_field'] : 'username';
				$passField = isset($step['password_field']) ? (string) $step['password_field'] : 'password';
				$data[$userField] = isset($this->vars['username']) ? $this->vars['username'] : '';
				$data[$passField] = isset($this->vars['password']) ? $this->vars['password'] : '';
				if (!empty($step['csrf_field'])) {
					$token = $this->client->token((string) $step['csrf_field']);
					$data[(string) $step['csrf_field']] = $token ?: '';
				}
				$this->client->postForm($path, $data);
				$this->status($step, 'LOGIN '.$path);
				$this->check('session authentifiée', $this->client->isAuthenticated(), true, true);
				break;
			case 'expect_text':
				$text = $this->value(isset($step['text']) ? $step['text'] : '');
				$this->check('texte '.$text, strpos($this->client->lastBody, $text) !== false, 'present', 'present');
				break;
			case 'expect_redirect':
				$url = $this->value(isset($step['url']) ? $step['url'] : '');
				$this->check('redirection '.$url, strpos($this->client->lastUrl, $url) !== false, $this->client->lastUrl, $url);
				break;
			default:
				$this->check('geste '.$gesture, false, $gesture, 'get|post|csrf_retrieve|expect_status|expect_text|expect_redirect');
		}
	}

	private function status(array $step, $label)
	{
		if (array_key_exists('expect_status', $step)) {
			$want = (int) $step['expect_status'];
			$this->check('HTTP '.$label, $this->client->lastStatus === $want, $this->client->lastStatus, $want);
		}
	}
}
