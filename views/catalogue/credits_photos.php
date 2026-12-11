<h1>Crédits photos</h1>
<p class="intro">Les photos des produits proviennent de Wikimedia Commons et sont publiées sous licence libre. Chaque photo est reproduite avec le nom de son auteur et sa licence.</p>
<table class="tableau">
  <thead><tr><th>Produit</th><th>Photo</th><th>Auteur</th><th>Licence</th></tr></thead>
  <tbody>
    <?php foreach ($credits as $id => $c): ?>
      <tr>
        <td><a href="/produit/<?= (int) $id ?>"><?= e($noms[(int) $id] ?? 'Produit ' . (int) $id) ?></a></td>
        <td><a href="<?= e($c['page']) ?>" rel="noopener" target="_blank"><?= e(preg_replace('/^File:/', '', $c['titre'])) ?></a></td>
        <td><?= e($c['auteur']) ?></td>
        <td><?= e($c['licence']) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
