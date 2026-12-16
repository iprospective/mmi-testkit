<?php $isAdmin = !empty($isAdmin); ?>
<section class="page-head">
  <h1>Configuration</h1>
  <p class="opacity">Défauts du fichier, surcharges administrateur et préférences utilisateur.</p>
</section>

<section class="card">
  <h2>Valeurs effectives</h2>
  <table class="grid">
    <tr><th>Éléments par page</th><td><?= e($config['ui_per_page'] ?? 25) ?></td></tr>
    <tr><th>Surcharges utilisateur</th><td><?= !empty($config['ui_allow_user_overrides']) ? 'autorisées' : 'désactivées' ?></td></tr>
  </table>
</section>

<?php if ($isAdmin): ?>
<section class="card">
  <h2>Administration</h2>
  <p class="opacity">Valeurs globales persistées dans <code>var/config/admin.json</code>.</p>
  <form method="post" action="/config/admin">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <div class="inline">
      <label>Éléments/page
        <select name="ui_per_page">
          <?php foreach (array(10, 25, 50, 100) as $value): ?>
            <option value="<?= $value ?>" <?= (int) ($config['ui_per_page'] ?? 25) === $value ? 'selected' : '' ?>><?= $value ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><input type="checkbox" name="ui_allow_user_overrides" value="1" <?= !empty($config['ui_allow_user_overrides']) ? 'checked' : '' ?>> Autoriser les préférences utilisateur</label>
    </div>
    <button type="submit">Enregistrer</button>
  </form>
</section>
<?php endif; ?>

<section class="card">
  <h2>Mes préférences</h2>
  <form method="post" action="/config/user">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <div class="inline">
      <label>Éléments/page
        <select name="ui_per_page">
          <?php foreach (array(10, 25, 50, 100) as $value): ?>
            <option value="<?= $value ?>" <?= (int) ($config['ui_per_page'] ?? 25) === $value ? 'selected' : '' ?>><?= $value ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button type="submit">Enregistrer</button>
    </div>
  </form>
  <form method="post" action="/config/user/reset">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <button type="submit" class="button">Réinitialiser mes préférences</button>
  </form>
</section>
