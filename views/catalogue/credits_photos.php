<h1>Crédits photos</h1>
<p class="intro">Les photos listées ci-dessous sont sous licence libre et proviennent de Wikimedia Commons et d'Openverse ; chacune est reproduite avec le nom de son auteur et sa licence. Les autres sont des visuels de produits ajoutés par l'équipe à titre d'illustration scolaire.</p>
<table class="tableau">
  <thead><tr><th>Produit</th><th>Photo</th><th>Auteur</th><th>Licence</th></tr></thead>
  <tbody>
    <?php foreach ($credits as $id => $c): ?>
      <tr>
        <td><?php if (isset($noms[(int) $id])): ?><a href="/produit/<?= (int) $id ?>"><?= e($noms[(int) $id]) ?></a><?php else: ?>Produit <?= (int) $id ?><?php endif; ?></td>
        <td><a href="<?= e($c['page']) ?>" rel="noopener" target="_blank"><?= e(preg_replace('/^File:/', '', $c['titre'])) ?></a></td>
        <td><?= e($c['auteur']) ?></td>
        <td><?= e($c['licence']) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
