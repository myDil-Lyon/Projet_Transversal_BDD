<h1>Recherche</h1>
<form method="get" action="/recherche" class="outils" role="search">
  <label><span class="visuellement-cache">Rechercher</span>
    <input type="search" name="q" value="<?= e($terme) ?>" minlength="2" maxlength="100" placeholder="Nom, description, catégorie…">
  </label>
  <button class="bouton" type="submit">Rechercher</button>
</form>
<?php if ($erreur): ?>
  <p class="alerte alerte--erreur"><?= e($erreur) ?></p>
<?php elseif ($terme !== '' && !$produits): ?>
  <p class="vide">Aucun produit ne correspond à « <?= e($terme) ?> ».</p>
<?php elseif ($produits): ?>
  <p class="aide"><?= count($produits) ?> résultat<?= count($produits) > 1 ? 's' : '' ?></p>
  <table class="tableau">
    <thead><tr><th>Produit</th><th>Catégorie</th><th class="nombre">Prix</th><th>Disponibilité</th></tr></thead>
    <tbody>
      <?php foreach ($produits as $p): ?>
        <tr>
          <td><a href="/produit/<?= $p->id() ?>"><?= e($p->nom()) ?></a></td>
          <td><?= e($p->categorie()) ?></td>
          <td class="nombre"><?= euros($p->prix()) ?></td>
          <td><?= $p->enStock() ? 'En stock' : 'Rupture' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
