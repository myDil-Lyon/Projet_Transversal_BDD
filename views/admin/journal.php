<?php
/** @var list<array<string, mixed>> $lignes */
/** @var list<string> $actions */
?>
<h1>Journal d'audit</h1>
<?php require __DIR__ . '/_menu.php'; ?>
<p class="aide">Les <?= (int) $limite ?> événements les plus récents. Le journal est alimenté par la base (triggers et procédures) : il ne peut être modifié ni depuis le site, ni depuis un compte applicatif.</p>

<form method="get" action="/admin/journal" class="actions-ligne">
  <label class="champ">Action
    <select name="action" onchange="this.form.submit()">
      <option value="">Toutes</option>
      <?php foreach ($actions as $a): ?>
        <option value="<?= e($a) ?>"<?= $a === $action ? ' selected' : '' ?>><?= e($a) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <noscript><button class="bouton bouton--secondaire" type="submit">Filtrer</button></noscript>
</form>

<?php if (!$lignes): ?><p class="vide">Aucun événement.</p><?php else: ?>
  <table class="tableau">
    <thead><tr><th>Date</th><th>Action</th><th>Cible</th><th class="masque-mobile">Compte</th><th>Détail</th></tr></thead>
    <tbody>
      <?php foreach ($lignes as $l): ?>
        <tr>
          <td><?= date_fr((string) $l['date_evenement'], true) ?></td>
          <td><?= e($l['action']) ?></td>
          <td><?= e($l['cible']) ?><?= $l['id_cible'] !== null ? ' n° ' . e($l['id_cible']) : '' ?></td>
          <td class="masque-mobile"><span class="aide"><?= e($l['compte']) ?></span></td>
          <td><?= e($l['details'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
