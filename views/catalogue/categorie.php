<?php
require_once dirname(__DIR__) . '/partials/icones.php';
$s = style_categorie((int) $categorie['id_categorie']);
$classesDispo = ['En stock' => 'ok', 'Stock faible' => 'faible', 'Rupture' => 'rupture'];
?>
<nav class="fil-ariane" aria-label="Fil d'Ariane">
  <a href="/">Catalogue</a> › <span aria-current="page"><?= e($categorie['nom']) ?></span>
</nav>

<h1><?= e($categorie['nom']) ?></h1>
<p class="intro"><?= e($categorie['description']) ?></p>

<section data-catalogue>
  <?php if (!$produits): ?>
    <p class="vide">Aucun produit n'est disponible dans cette catégorie pour le moment.</p>
  <?php else: ?>
    <div class="outils" role="search">
      <label>
        <span class="visuellement-cache">Rechercher un produit</span>
        <input type="search" placeholder="Rechercher…" data-filtre-texte>
      </label>
      <label class="case">
        <input type="checkbox" data-filtre-stock> En stock uniquement
      </label>
      <label>
        Trier :
        <select data-tri>
          <option value="rang">Nom</option>
          <option value="prix-asc">Prix croissant</option>
          <option value="prix-desc">Prix décroissant</option>
        </select>
      </label>
      <span class="outils__compte" data-compte aria-live="polite"><?= pluriel(count($produits), 'produit') ?></span>
    </div>

    <div class="grille-produits" data-grille>
      <?php foreach ($produits as $p):
        $dispo = $classesDispo[$p['disponibilite']] ?? 'ok';
        $rupture = (int) $p['stock'] === 0;
        $photo = image_produit($p); ?>
        <article class="produit" data-produit
                 data-id="<?= (int) $p['id_produit'] ?>"
                 data-nom="<?= e($p['nom']) ?>"
                 data-prix="<?= e($p['prix']) ?>"
                 data-stock="<?= (int) $p['stock'] ?>"
                 data-image="<?= e($photo ?? '') ?>"
                 data-rang="<?= (int) $p['rang'] ?>">
          <div class="produit__image">
            <?php if ($photo): ?>
              <img src="<?= e($photo) ?>" alt="<?= e($p['nom']) ?>" loading="lazy" decoding="async" width="400" height="400">
            <?php else: ?>
              <?= icone($s['icone'], 'icone icone--image') ?>
            <?php endif; ?>
          </div>
          <h2 class="produit__nom"><?= e($p['nom']) ?></h2>
          <p class="produit__prix"><?= e($p['prix_affiche']) ?></p>
          <p class="dispo dispo--<?= $dispo ?>"><?= e($p['disponibilite']) ?></p>
          <button type="button" class="bouton" data-ajouter <?= $rupture ? 'disabled' : '' ?>
                  aria-label="Ajouter <?= e($p['nom']) ?> au panier">
            <?= $rupture ? 'Indisponible' : 'Ajouter au panier' ?>
          </button>
        </article>
      <?php endforeach; ?>
    </div>

    <p class="vide" data-aucun-resultat hidden>Aucun produit ne correspond à votre recherche.</p>
  <?php endif; ?>
</section>
