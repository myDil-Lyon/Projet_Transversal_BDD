<h1>Nos catégories</h1>

<div class="grille">
  <?php foreach ($categories as $c): ?>
    <a class="carte" href="/categorie/<?= (int) $c['id_categorie'] ?>">
      <h2><?= e($c['nom']) ?></h2>
      <p><?= e($c['description']) ?></p>
      <span class="badge"><?= (int) $c['nb_produits'] ?> produits</span>
    </a>
  <?php endforeach; ?>
</div>
