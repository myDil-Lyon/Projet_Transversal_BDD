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
    <form method="post" action="/commande/validation" class="formulaire">
      <?= champ_csrf() ?>
      <label class="champ">Rue
        <input type="text" name="rue" value="<?= ancien($saisie, 'rue') ?>" required maxlength="255" autocomplete="street-address">
      </label>
      <div class="grille-2">
        <label class="champ">Code postal
          <input type="text" name="code_postal" value="<?= ancien($saisie, 'code_postal') ?>" required maxlength="10" autocomplete="postal-code">
        </label>
        <label class="champ">Ville
          <input type="text" name="ville" value="<?= ancien($saisie, 'ville') ?>" required maxlength="100" autocomplete="address-level2">
        </label>
      </div>
      <button class="bouton" type="submit">Commander (<?= euros($total) ?>)</button>
    </form>
  </section>
</div>
