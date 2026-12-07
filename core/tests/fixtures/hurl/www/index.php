<?php
// Application factice des tests de l'adaptateur Hurl (RM3857) : connexion à jeton CSRF + page protégée.
session_start();
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $path === '/login') {
	$ok = isset($_POST['token'], $_SESSION['token']) && hash_equals($_SESSION['token'], $_POST['token'])
		&& ($_POST['username'] ?? '') === 'agent' && ($_POST['password'] ?? '') === 'fixture-pass';
	if ($ok) {
		$_SESSION['auth'] = 1;
	}
	header('Location: /home');
	http_response_code(302);
	exit;
}
if ($path === '/home') {
	echo empty($_SESSION['auth']) ? '<form><input name="password"></form>' : 'Bienvenue <a href="/logout.php">sortir</a> id='.(int) ($_GET['id'] ?? 0);
	exit;
}
$_SESSION['token'] = bin2hex(random_bytes(12));
echo '<form><input type="hidden" name="token" value="'.$_SESSION['token'].'"><input name="password"></form>';
