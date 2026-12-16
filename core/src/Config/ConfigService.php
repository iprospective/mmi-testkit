<?php
namespace Mmi\TestKit\Config;

use Mmi\TestKit\Http\Session;

/**
 * Réglages de l'interface web : défauts (config/defaults.php), surcharges administrateur
 * persistées dans var/config/admin.json, préférences utilisateur en session.
 */
class ConfigService
{
	const ADMIN_KEYS = array('ui_per_page', 'ui_allow_user_overrides');
	const USER_KEYS = array('ui_per_page');
	const PER_PAGE = array(10, 25, 50, 100);

	public static function applyAdmin(array $config)
	{
		$file = self::adminFile($config);
		if (!is_file($file)) {
			return $config;
		}
		$data = json_decode((string) file_get_contents($file), true);
		if (!is_array($data)) {
			return $config;
		}
		return array_merge($config, self::sanitize($data, self::ADMIN_KEYS));
	}

	public static function applyUser(array $config)
	{
		if (empty($config['ui_allow_user_overrides'])) {
			return $config;
		}
		$data = Session::get('ui_settings', array());
		if (!is_array($data)) {
			return $config;
		}
		return array_merge($config, self::sanitize($data, self::USER_KEYS));
	}

	public static function saveAdmin(array $values, array $config)
	{
		$data = self::sanitize($values, self::ADMIN_KEYS);
		$file = self::adminFile($config);
		$dir = dirname($file);
		if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
			throw new \RuntimeException('Répertoire de configuration impossible');
		}
		$current = array();
		if (is_file($file)) {
			$decoded = json_decode((string) file_get_contents($file), true);
			if (is_array($decoded)) {
				$current = $decoded;
			}
		}
		$current = array_merge($current, $data);
		$json = json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
		if (file_put_contents($file, $json, LOCK_EX) === false) {
			throw new \RuntimeException('Écriture de configuration impossible');
		}
		@chmod($file, 0600);
		return $current;
	}

	public static function saveUser(array $values)
	{
		$data = self::sanitize($values, self::USER_KEYS);
		$current = Session::get('ui_settings', array());
		if (!is_array($current)) {
			$current = array();
		}
		Session::set('ui_settings', array_merge($current, $data));
	}

	public static function clearUser()
	{
		Session::remove('ui_settings');
	}

	public static function adminFile(array $config)
	{
		if (!empty($config['admin_config_file'])) {
			return (string) $config['admin_config_file'];
		}
		$root = dirname((string) $config['base_path']);
		return $root.'/var/config/admin.json';
	}

	public static function sanitize(array $values, array $allowed)
	{
		$out = array();
		foreach ($allowed as $key) {
			if (!array_key_exists($key, $values)) {
				continue;
			}
			$value = $values[$key];
			if ($key === 'ui_per_page') {
				$value = (int) $value;
				if (in_array($value, self::PER_PAGE, true)) {
					$out[$key] = $value;
				}
			} elseif ($key === 'ui_allow_user_overrides') {
				$out[$key] = in_array($value, array(true, 1, '1', 'true', 'on'), true);
			}
		}
		return $out;
	}
}
