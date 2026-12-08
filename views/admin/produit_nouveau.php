<h1>Nouveau produit</h1>
<?php require __DIR__ . '/_menu.php'; $valeurs = $saisie; ?>
<form method="post" action="/admin/produits" class="formulaire carte carte--etroite">
  <?= champ_csrf() ?>
  <?php require __DIR__ . '/_form_produit.php'; ?>
  <div class="grille-2">
    <label class="champ">Prix (€) <input type="text" name="prix" inputmode="decimal" value="<?= e($valeurs['prix'] ?? '') ?>" required></label>
    <label class="champ">Stock initial <input type="number" name="stock" min="0" value="<?= e($valeurs['stock'] ?? '0') ?>" required></label>
  </div>
  <button class="bouton" type="submit">Ajouter au catalogue</button>
</form>
