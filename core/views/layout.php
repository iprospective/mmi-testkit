<?php
$success = \Mmi\TestKit\Http\Session::pullFlash('success');
$error = \Mmi\TestKit\Http\Session::pullFlash('error');
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'MMI TestKit') ?> — MMI TestKit</title>
<link rel="stylesheet" href="/assets/style.css">
<link rel="icon" type="image/svg+xml" href="/assets/testkit-mark.svg">
</head>
<body>
<?php $currentUser = \Mmi\TestKit\Http\Auth::user(); ?>
<header class="topbar">
  <div class="brand"><a href="/"><img class="brand-mark" src="/assets/testkit-mark.svg" alt=""> MMI TestKit</a></div>
  <div class="topbar-right">
    <nav>
      <a href="/">Tableau de bord</a>
      <a href="/reports">Rapports</a>
      <a href="/run">Lancer</a>
      <a href="/anomalies">Anomalies</a>
    </nav>
    <a class="auth-config" href="/config">Config</a>
    <span class="auth-user">Connecté<?= $currentUser !== '' ? ' : '.e($currentUser) : '' ?></span>
    <a class="auth-logout" href="<?= e(\Mmi\TestKit\Http\Auth::logoutUrl()) ?>">Déconnexion</a>
  </div>
</header>
<main>
  <?php if ($success): ?><div class="flash success"><?= e($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<footer>MMI DevTools / TestKit — recette uniquement</footer>
</body>
</html>
