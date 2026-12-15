<?php /** @var App\Models\Commande $commande */
require_once dirname(__DIR__) . '/partials/icones.php'; ?>
<h1>Paiement de la commande n° <?= $commande->id() ?></h1>
<ol class="etapes" aria-label="Étapes de la commande">
  <li>Panier et livraison</li><li class="etapes__active">Paiement</li><li>Suivi</li>
</ol>

<div class="grille-commande">
  <section class="carte">
    <h2>Récapitulatif</h2>
    <table class="tableau tableau--articles">
      <tbody>
        <?php foreach ($lignes as $l):
          $photo = image_produit(['id_produit' => $l->idProduit(), 'image_url' => isset($enVente[$l->idProduit()]) ? $enVente[$l->idProduit()]->imageUrl() : null]); ?>
          <tr>
            <td class="article">
              <?php if ($photo): ?><img class="article__vignette" src="<?= e($photo) ?>" alt="" width="48" height="48" loading="lazy">
              <?php else: ?><span class="article__vignette article__vignette--vide"><?= icone(style_categorie(0)['icone'], 'icone') ?></span><?php endif; ?>
              <span><?= e($l->produit()) ?> × <?= $l->quantite() ?></span>
            </td>
            <td class="nombre"><?= euros($l->sousTotal()) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr><th>Total</th><th class="nombre"><?= euros($commande->montantTotal()) ?></th></tr></tfoot>
    </table>
    <p class="aide">Livraison : <?= e($commande->adresseLivraison()) ?></p>
  </section>

  <section class="carte">
    <h2>Moyen de paiement</h2>
    <form method="post" action="/commande/<?= $commande->id() ?>/paiement" class="formulaire">
      <?= champ_csrf() ?>
      <?php foreach ($methodes as $i => $m): ?>
        <label class="choix">
          <input type="radio" name="methode" value="<?= e($m->value) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
          <span><?= e($m->libelle()) ?></span>
        </label>
      <?php endforeach; ?>
      <label class="champ">Titulaire
        <input type="text" name="titulaire" required maxlength="150" autocomplete="cc-name">
      </label>
      <p class="encadre">Démonstration : le paiement est simulé. Sur un vrai site, le numéro de carte est saisi
        chez le prestataire (Stripe, PayPal) et n'arrive jamais sur notre serveur. Nous ne gardons qu'un jeton
        et les 4 derniers chiffres.</p>
      <button class="bouton" type="submit">Payer <?= euros($commande->montantTotal()) ?></button>
    </form>
    <p class="aide"><a href="/mon-compte/commandes/<?= $commande->id() ?>">Payer plus tard</a></p>
  </section>
</div>
<?php if ($viderPanier): ?>
  <script src="<?= asset('/js/vider-panier.js') ?>" defer></script>
<?php endif; ?>
