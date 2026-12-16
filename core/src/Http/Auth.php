<?php
namespace Mmi\TestKit\Http;

class Auth
{
	public static function check()
	{
		if (Session::get('web_auth') === true) {
			return true;
		}
		$remote = isset($_SERVER['REMOTE_USER']) ? (string) $_SERVER['REMOTE_USER'] : '';
		if ($remote !== '') {
			Session::set('web_auth', true);
			Session::set('web_user', $remote);
			return true;
		}
		return false;
	}

	public static function user()
	{
		if (Session::get('web_user')) {
			return (string) Session::get('web_user');
		}
		return isset($_SERVER['REMOTE_USER']) ? (string) $_SERVER['REMOTE_USER'] : '';
	}

	/**
	 * Groupes OIDC posés par Apache (RequestHeader set X-Remote-Groups).
	 * Lus seulement quand Apache a authentifié la requête (REMOTE_USER) : sans OIDC,
	 * l'en-tête viendrait du client et ne prouve rien.
	 */
	public static function groups()
	{
		if (!self::oidc()) {
			return array();
		}
		$raw = isset($_SERVER['HTTP_X_REMOTE_GROUPS']) ? (string) $_SERVER['HTTP_X_REMOTE_GROUPS'] : '';
		return array_values(array_filter(array_map('trim', explode(',', $raw))));
	}

	public static function isAdmin()
	{
		if (!self::check()) {
			return false;
		}
		$user = self::user();
		$users = array_filter(array_map('trim', explode(',', (string) getenv('MMI_TESTKIT_ADMIN_USERS'))));
		$rawGroups = (string) getenv('MMI_TESTKIT_ADMIN_GROUPS');
		$groups = $rawGroups !== '' ? array_filter(array_map('trim', explode(',', $rawGroups))) : array();
		if ($user === '' && empty($users) && empty($groups)) {
			return true;
		}
		if ($user !== '' && in_array($user, $users, true)) {
			return true;
		}
		return count(array_intersect(self::groups(), $groups)) > 0;
	}

	public static function isConfigured()
	{
		return (string) getenv('MMI_TESTKIT_WEB_PASSWORD_HASH') !== ''
			|| (string) getenv('MMI_TESTKIT_WEB_PASSWORD') !== '';
	}

	public static function attempt($password)
	{
		$hash = (string) getenv('MMI_TESTKIT_WEB_PASSWORD_HASH');
		if ($hash !== '') {
			$ok = password_verify((string) $password, $hash);
		} else {
			$plain = (string) getenv('MMI_TESTKIT_WEB_PASSWORD');
			$ok = $plain !== '' && hash_equals($plain, (string) $password);
		}
		if (!$ok) {
			return false;
		}
		session_regenerate_id(true);
		Session::set('web_auth', true);
		return true;
	}

	public static function logout()
	{
		Session::remove('web_auth');
		Session::remove('web_user');
		session_regenerate_id(true);
	}

	/** Vrai quand la requête a été authentifiée par Apache (mod_auth_openidc). */
	public static function oidc()
	{
		return isset($_SERVER['REMOTE_USER']) && (string) $_SERVER['REMOTE_USER'] !== '';
	}

	public static function logoutUrl()
	{
		if (self::oidc()) {
			$host = isset($_SERVER['SERVER_NAME']) ? (string) $_SERVER['SERVER_NAME'] : '';
			$back = $host !== '' ? 'https://'.$host.'/logged-out' : '/logged-out';
			return '/oidc/callback?logout='.rawurlencode($back);
		}
		return '/logout';
	}
}
