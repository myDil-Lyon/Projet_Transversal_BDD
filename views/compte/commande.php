<?php /** @var App\Models\Commande $commande */ $livraison = $commande->livraison();
require_once dirname(__DIR__) . '/partials/icones.php'; ?>
<nav class="fil-ariane"><a href="/mon-compte/commandes">Mes commandes</a> › Commande n° <?= $commande->id() ?></nav>
<h1>Commande n° <?= $commande->id() ?></h1>
<p>Passée le <?= date_fr($commande->dateCommande(), true) ?> ·
  <span class="badge badge--<?= e($commande->statut()->value) ?>"><?= e($commande->statut()->libelle()) ?></span></p>

<div class="grille-commande">
  <section class="carte">
    <h2>Articles</h2>
    <table class="tableau">
      <thead><tr><th>Produit</th><th class="nombre">Prix payé</th><th class="nombre">Qté</th><th class="nombre">Sous-total</th></tr></thead>
      <tbody>
        <?php foreach ($lignes as $l):
          $photo = image_produit(['id_produit' => $l->idProduit(), 'image_url' => isset($enVente[$l->idProduit()]) ? $enVente[$l->idProduit()]->imageUrl() : null]); ?>
          <tr>
            <td class="article">
              <?php if ($photo): ?><img class="article__vignette" src="<?= e($photo) ?>" alt="" width="48" height="48" loading="lazy">
              <?php else: ?><span class="article__vignette article__vignette--vide"><?= icone(style_categorie(0)['icone'], 'icone') ?></span><?php endif; ?>
              <span><?php if (isset($enVente[$l->idProduit()])): ?><a href="/produit/<?= $l->idProduit() ?>"><?= e($l->produit()) ?></a>
              <?php else: ?><?= e($l->produit()) ?><br><span class="aide">N'est plus en vente</span><?php endif; ?></span>
            </td>
            <td class="nombre"><?= euros($l->prixUnitaire()) ?></td>
            <td class="nombre"><?= $l->quantite() ?></td>
            <td class="nombre"><?= euros($l->sousTotal()) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr><th colspan="3">Total</th><th class="nombre"><?= euros($commande->montantTotal()) ?></th></tr></tfoot>
    </table>
  </section>

  <section class="carte">
    <h2>Livraison</h2>
    <p><?= e($commande->adresseLivraison()) ?></p>
    <p>Statut : <strong><?= e($livraison->statut()?->libelle() ?? '') ?></strong></p>
    <?php if ($livraison->transporteur()): ?>
      <p><?= e($livraison->transporteur()) ?> · suivi n° <?= e($livraison->numeroSuivi()) ?></p>
    <?php endif; ?>

    <?php if ($commande->statut() === App\Models\StatutCommande::EnAttente): ?>
      <p><a class="bouton" href="/commande/<?= $commande->id() ?>/paiement">Payer la commande</a></p>
    <?php endif; ?>
    <?php if ($commande->statut()->peutEtreAnnulee()): ?>
      <form method="post" action="/mon-compte/commandes/<?= $commande->id() ?>/annuler"
            onsubmit="return confirm('Annuler cette commande ?');">
        <?= champ_csrf() ?>
        <button class="bouton bouton--danger" type="submit">Annuler la commande</button>
      </form>
    <?php endif; ?>
  </section>
</div>
