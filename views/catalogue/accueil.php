<?php require_once dirname(__DIR__) . '/partials/icones.php'; ?>
<section class="banniere">
  <h1>Bienvenue sur Comptoir</h1>
  <p>High-tech, maison, mode, sport, beauté et loisirs : choisissez une catégorie.</p>
</section>

<ul class="liste-categories">
  <?php foreach ($categories as $c):
    $id = (int) $c['id_categorie'];
    $photo = isset($vitrines[$id]) ? image_produit(['id_produit' => $vitrines[$id]]) : null; ?>
    <li>
      <a href="/categorie/<?= $id ?>">
        <span class="liste-categories__image">
          <?php if ($photo): ?>
            <img src="<?= e($photo) ?>" alt="" loading="lazy" decoding="async" width="400" height="300">
          <?php else: ?>
            <?= icone(style_categorie($id)['icone']) ?>
          <?php endif; ?>
        </span>
        <span class="liste-categories__texte">
          <span class="liste-categories__nom"><?= e($c['nom']) ?></span>
          <span class="liste-categories__desc"><?= e($c['description']) ?></span>
          <span class="liste-categories__nb"><?= pluriel((int) $c['nb_produits'], 'produit') ?></span>
        </span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>
