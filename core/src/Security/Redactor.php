<?php
namespace Mmi\TestKit\Security;

/**
 * Redaction des secrets dans les rapports, historiques et logs.
 *
 * Le but est de ne jamais propager un mot de passe, token, clé privée ou URL
 * authentifiée dans un artefact de test.
 */
class Redactor
{
	/**
	 * @param mixed $value
	 * @return mixed
	 */
	public static function redact($value)
	{
		if (is_array($value)) {
			$out = array();
			foreach ($value as $key => $item) {
				$out[$key] = self::redact($item);
			}
			return $out;
		}
		if (is_string($value)) {
			return self::string($value);
		}
		return $value;
	}

	/**
	 * @param string $value
	 * @return string
	 */
	public static function string($value)
	{
		$value = (string) $value;

		// Clés/valeurs de type password=..., token: ..., api_key=...
		$value = preg_replace(
			'/\b(password|passwd|pwd|pass|token|secret|api[_-]?key|authorization)\b\s*[:=]\s*([^\s,;]+)/i',
			'$1=[REDACTED]',
			$value
		);

		// URL avec identifiants : scheme://user:pass@host
		$value = preg_replace('#([a-z][a-z0-9+.-]*://)[^/@\s]+@#i', '$1[REDACTED]@', $value);

		// En-têtes Bearer.
		$value = preg_replace('/\bBearer\s+[A-Za-z0-9._~+\/=-]+/i', 'Bearer [REDACTED]', $value);

		// Clés privées PEM/OpenSSH.
		$value = preg_replace(
			'/-----BEGIN [^-]+ PRIVATE KEY-----.*?-----END [^-]+ PRIVATE KEY-----/s',
			'[REDACTED PRIVATE KEY]',
			$value
		);

		return $value;
	}
}
