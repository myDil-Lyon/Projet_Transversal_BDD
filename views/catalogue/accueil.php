<h1>Catalogue</h1>
<p class="intro">Choisissez une catégorie.</p>

<ul class="liste-categories">
  <?php foreach ($categories as $c): ?>
    <li>
      <a href="/categorie/<?= (int) $c['id_categorie'] ?>">
        <span class="liste-categories__nom"><?= e($c['nom']) ?></span>
        <span class="liste-categories__desc"><?= e($c['description']) ?></span>
        <span class="liste-categories__nb"><?= pluriel((int) $c['nb_produits'], 'produit') ?></span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>
