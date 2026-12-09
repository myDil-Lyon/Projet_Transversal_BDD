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
    <?php if ($produit->nbAvis() > 0): ?>
      <p class="note"><span aria-hidden="true"><?= etoiles($produit->noteMoyenne()) ?></span>
        <?= e(number_format((float) $produit->noteMoyenne(), 1, ',', '')) ?>/5 · <?= $produit->nbAvis() ?> avis</p>
    <?php endif; ?>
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

<section class="section" id="avis">
  <h2>Avis des clients</h2>
  <?php if (!$avis): ?>
    <p class="vide">Aucun avis pour le moment.</p>
  <?php endif; ?>
  <?php foreach ($avis as $a): ?>
    <article class="avis">
      <p><strong><?= e($a->auteur()) ?></strong> · <span aria-label="<?= $a->note() ?> sur 5"><?= etoiles($a->note()) ?></span>
        <span class="aide">le <?= date_fr($a->dateAvis()) ?></span></p>
      <?php if ($a->commentaire()): ?><p><?= nl2br(e($a->commentaire())) ?></p><?php endif; ?>
    </article>
  <?php endforeach; ?>

  <?php if ($peutNoter): ?>
    <details class="carte">
      <summary>Donner mon avis</summary>
      <p class="aide">Seuls les clients qui ont reçu ce produit peuvent le noter.</p>
      <form method="post" action="/produit/<?= $produit->id() ?>/avis" class="formulaire">
        <?= champ_csrf() ?>
        <label class="champ">Note
          <select name="note" required>
            <?php for ($n = 5; $n >= 1; $n--): ?><option value="<?= $n ?>"><?= $n ?> / 5</option><?php endfor; ?>
          </select>
        </label>
        <label class="champ">Commentaire (facultatif)
          <textarea name="commentaire" rows="3" maxlength="1000"></textarea>
        </label>
        <button class="bouton" type="submit">Publier</button>
      </form>
    </details>
  <?php endif; ?>
</section>
