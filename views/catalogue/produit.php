<?php
require_once dirname(__DIR__) . '/partials/icones.php';
/** @var App\Models\Produit $produit */
$photo = image_produit(['id_produit' => $produit->id(), 'image_url' => $produit->imageUrl()]);
?>
<nav class="fil-ariane" aria-label="Fil d'Ariane">
  <a href="/">Catalogue</a> › <a href="/categorie/<?= $produit->idCategorie() ?>"><?= e($produit->categorie()) ?></a>
  › <span aria-current="page"><?= e($produit->nom()) ?></span>
</nav>

<div class="fiche-produit">
  <div class="produit__image">
    <?php if ($photo): ?>
      <img src="<?= e($photo) ?>" alt="<?= e($produit->nom()) ?>" width="400" height="400">
    <?php else: ?>
      <?= icone(style_categorie($produit->idCategorie())['icone'], 'icone icone--image') ?>
    <?php endif; ?>
  </div>
  <div data-produit data-id="<?= $produit->id() ?>" data-nom="<?= e($produit->nom()) ?>"
       data-prix="<?= e($produit->prix()) ?>" data-stock="<?= $produit->stock() ?>" data-image="<?= e($photo ?? '') ?>">
    <h1><?= e($produit->nom()) ?></h1>
    <?php if ($produit->boutique()): ?><p class="aide">Vendu par <strong><?= e($produit->boutique()) ?></strong></p><?php endif; ?>
    <p class="produit__prix prix-grand"><?= euros($produit->prix()) ?></p>
    <p class="dispo dispo--<?= $produit->stock() === 0 ? 'rupture' : ($produit->stock() < 10 ? 'faible' : 'ok') ?>">
      <?= $produit->stock() === 0 ? 'Rupture' : ($produit->stock() < 10 ? 'Plus que ' . $produit->stock() . ' en stock' : 'En stock') ?>
    </p>
    <p><?= nl2br(e($produit->description())) ?></p>
    <button type="button" class="bouton" data-ajouter <?= $produit->enStock() ? '' : 'disabled' ?>>
      <?= $produit->enStock() ? 'Ajouter au panier' : 'Indisponible' ?>
    </button>
  </div>
</div>
