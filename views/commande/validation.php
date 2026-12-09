<h1>Valider ma commande</h1>
<ol class="etapes" aria-label="Étapes de la commande">
  <li class="etapes__active">Panier et livraison</li><li>Paiement</li><li>Suivi</li>
</ol>

<div class="grille-commande">
  <section class="carte">
    <h2>Articles</h2>
    <table class="tableau">
      <thead><tr><th>Produit</th><th class="nombre">Prix</th><th class="nombre">Qté</th><th class="nombre">Sous-total</th></tr></thead>
      <tbody>
        <?php foreach ($lignes as $l): ?>
          <tr>
            <td><?= e($l['produit']->nom()) ?>
              <?php if ($l['quantite'] > $l['produit']->stock()): ?>
                <br><span class="dispo dispo--rupture">Stock disponible : <?= $l['produit']->stock() ?></span>
              <?php endif; ?></td>
            <td class="nombre"><?= euros($l['produit']->prix()) ?></td>
            <td class="nombre"><?= $l['quantite'] ?></td>
            <td class="nombre"><?= euros($l['sous_total']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr><th colspan="3">Total</th><th class="nombre"><?= euros($total) ?></th></tr></tfoot>
    </table>
    <p class="aide">Le prix est relu dans le catalogue : il ne peut pas être modifié depuis le navigateur.</p>
  </section>

  <section class="carte">
    <h2>Adresse de livraison</h2>
    <?php if ($adresses): ?>
      <form method="post" action="/commande/validation" class="formulaire">
        <?= champ_csrf() ?>
        <?php foreach ($adresses as $a): ?>
          <label class="choix">
            <input type="radio" name="id_adresse" value="<?= $a->id() ?>" <?= $a->parDefaut() ? 'checked' : '' ?> required>
            <span><strong><?= e($a->libelle()) ?></strong><br><?= e($a->enLigne()) ?></span>
          </label>
        <?php endforeach; ?>
        <button class="bouton" type="submit">Commander (<?= euros($total) ?>)</button>
      </form>
    <?php else: ?>
      <p>Ajoutez une adresse pour continuer.</p>
    <?php endif; ?>

    <details <?= $adresses ? '' : 'open' ?>>
      <summary>Nouvelle adresse</summary>
      <?php $retour = '/commande/validation'; require dirname(__DIR__) . '/compte/_form_adresse.php'; ?>
    </details>
  </section>
</div>
