<p><a href="/">← Toutes les catégories</a></p>
<h1><?= e($categorie['nom']) ?></h1>
<p class="sous-titre"><?= e($categorie['description']) ?></p>

<div class="grille">
  <?php foreach ($produits as $p): ?>
    <article class="carte produit">
      <h2><?= e($p['nom']) ?></h2>
      <p class="prix"><?= e($p['prix_affiche']) ?></p>
      <?php $classe = ['En stock' => 'ok', 'Stock faible' => 'faible', 'Rupture' => 'rupture'][$p['disponibilite']] ?? ''; ?>
      <span class="dispo <?= $classe ?>"><?= e($p['disponibilite']) ?></span>
      <button type="button" class="ajouter" data-id="<?= (int) $p['id_produit'] ?>"
              <?= $p['stock'] == 0 ? 'disabled' : '' ?>>Ajouter au panier</button>
    </article>
  <?php endforeach; ?>
</div>
