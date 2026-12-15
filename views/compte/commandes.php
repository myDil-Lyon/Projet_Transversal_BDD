<?php require_once dirname(__DIR__) . '/partials/icones.php'; ?>
<h1>Mes commandes</h1>
<?php if (!$commandes): ?>
  <p class="vide">Aucune commande pour le moment. <a href="/">Découvrir le catalogue</a></p>
<?php else: ?>
  <table class="tableau">
    <thead><tr><th>N°</th><th>Articles</th><th>Date</th><th>Statut</th><th class="masque-mobile">Livraison</th><th class="nombre">Total</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($commandes as $c): ?>
        <tr>
          <td><?= $c->id() ?></td>
          <td>
            <span class="article article--liste">
              <?php $lignes = $articles[$c->id()] ?? [];
              foreach (array_slice($lignes, 0, 3) as $l):
                $photo = image_produit(['id_produit' => $l->idProduit(), 'image_url' => isset($enVente[$l->idProduit()]) ? $enVente[$l->idProduit()]->imageUrl() : null]); ?>
                <?php if ($photo): ?><img class="article__vignette" src="<?= e($photo) ?>" alt="<?= e($l->produit()) ?>" title="<?= e($l->produit()) ?>" width="48" height="48" loading="lazy">
                <?php else: ?><span class="article__vignette article__vignette--vide" title="<?= e($l->produit()) ?>"><?= icone(style_categorie(0)['icone'], 'icone') ?></span><?php endif; ?>
              <?php endforeach; ?>
              <?php if (count($lignes) > 3): ?><span class="aide">+<?= count($lignes) - 3 ?></span><?php endif; ?>
            </span>
          </td>
          <td><?= date_fr($c->dateCommande()) ?></td>
          <td><span class="badge badge--<?= e($c->statut()->value) ?>"><?= e($c->statut()->libelle()) ?></span></td>
          <td class="masque-mobile"><?= e($c->livraison()->statut()?->libelle() ?? '') ?></td>
          <td class="nombre"><?= euros($c->montantTotal()) ?></td>
          <td><a href="/mon-compte/commandes/<?= $c->id() ?>">Détail</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
