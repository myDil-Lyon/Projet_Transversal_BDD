<?php /** @var App\Models\Commande $commande */
use App\Models\StatutCommande;
$livraison = $commande->livraison(); $statut = $commande->statut(); ?>
<nav class="fil-ariane"><a href="/admin/commandes">Commandes</a> › N° <?= $commande->id() ?></nav>
<h1>Commande n° <?= $commande->id() ?></h1>
<?php require __DIR__ . '/_menu.php'; ?>
<p><?= e($commande->client()) ?> · <?= date_fr($commande->dateCommande(), true) ?> ·
  <span class="badge badge--<?= e($statut->value) ?>"><?= e($statut->libelle()) ?></span></p>

<div class="grille-commande">
  <section class="carte">
    <h2>Articles</h2>
    <table class="tableau">
      <thead><tr><th>Produit</th><th class="nombre">Prix payé</th><th class="nombre">Qté</th><th class="nombre">Sous-total</th></tr></thead>
      <tbody>
        <?php foreach ($lignes as $l): ?>
          <tr>
            <td><a href="/admin/produits/<?= $l->idProduit() ?>"><?= e($l->produit()) ?></a></td>
            <td class="nombre"><?= euros($l->prixUnitaire()) ?></td>
            <td class="nombre"><?= $l->quantite() ?></td>
            <td class="nombre"><?= euros($l->sousTotal()) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr><th colspan="3">Total</th><th class="nombre"><?= euros($commande->montantTotal()) ?></th></tr></tfoot>
    </table>

    <h2>Paiement</h2>
    <?php if ($paiement === null): ?><p class="vide">Pas encore payée.</p><?php else: ?>
      <p><?= e($paiement->methode()->libelle()) ?> <?= e($paiement->carteMasquee() ?? '') ?> ·
        <?= euros($paiement->montant()) ?> · <?= e($paiement->statut()->libelle()) ?> · <?= date_fr($paiement->datePaiement(), true) ?></p>
    <?php endif; ?>
  </section>

  <section class="carte">
    <h2>Livraison</h2>
    <p><?= e($commande->adresseLivraison()) ?></p>
    <p>Statut : <strong><?= e($livraison->statut()?->libelle() ?? '') ?></strong></p>
    <?php if ($livraison->transporteur()): ?>
      <p><?= e($livraison->transporteur()) ?> · suivi n° <?= e($livraison->numeroSuivi()) ?></p>
    <?php endif; ?>

    <?php if ($statut === StatutCommande::Payee): ?>
      <form method="post" action="/admin/commandes/<?= $commande->id() ?>/expedier" class="formulaire">
        <?= champ_csrf() ?>
        <label class="champ">Transporteur <input type="text" name="transporteur" required maxlength="100" placeholder="Colissimo"></label>
        <label class="champ">Numéro de suivi <input type="text" name="numero_suivi" required maxlength="100"></label>
        <button class="bouton" type="submit">Expédier</button>
      </form>
    <?php elseif ($statut === StatutCommande::Expediee): ?>
      <form method="post" action="/admin/commandes/<?= $commande->id() ?>/livrer">
        <?= champ_csrf() ?>
        <button class="bouton" type="submit">Confirmer la livraison</button>
      </form>
    <?php endif; ?>

    <?php if ($statut->peutEtreAnnulee()): ?>
      <form method="post" action="/admin/commandes/<?= $commande->id() ?>/annuler"
            onsubmit="return confirm('Annuler cette commande ? Le stock sera remis à jour.');">
        <?= champ_csrf() ?>
        <button class="bouton bouton--danger" type="submit">Annuler la commande</button>
      </form>
    <?php endif; ?>
  </section>
</div>
