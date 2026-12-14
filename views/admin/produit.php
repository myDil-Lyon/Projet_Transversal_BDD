<?php /** @var App\Models\Produit $produit */ ?>
<nav class="fil-ariane"><a href="/admin/produits">Produits</a> › <?= e($produit->nom()) ?></nav>
<h1><?= e($produit->nom()) ?> <?php if (!$produit->actif()): ?><span class="badge badge--annulee">Retiré de la vente</span><?php endif; ?></h1>
<?php require __DIR__ . '/_menu.php'; ?>

<form method="post" action="/admin/produits/<?= $produit->id() ?>" class="formulaire carte carte--etroite">
  <?= champ_csrf() ?>
  <?php $valeurs = ['id_categorie' => $produit->idCategorie(), 'nom' => $produit->nom(),
                    'description' => $produit->description(), 'image_url' => $produit->imageUrl()];
        require __DIR__ . '/_form_produit.php'; ?>
  <div class="grille-2">
    <label class="champ">Prix (€) <input type="text" name="prix" inputmode="decimal" value="<?= e(number_format($produit->prix(), 2, '.', '')) ?>" required></label>
    <label class="champ">Stock <input type="number" name="stock" min="0" value="<?= $produit->stock() ?>" required></label>
  </div>
  <p class="aide">Les commandes déjà passées gardent le prix payé.</p>
  <button class="bouton" type="submit">Enregistrer</button>
</form>

<form method="post" action="/admin/produits/<?= $produit->id() ?>/activation" class="carte carte--etroite">
  <?= champ_csrf() ?>
  <button class="bouton <?= $produit->actif() ? 'bouton--danger' : '' ?>" type="submit">
    <?= $produit->actif() ? 'Retirer de la vente' : 'Remettre en vente' ?></button>
  <p class="aide">Un produit déjà vendu n'est jamais supprimé : il est retiré de la vente.</p>
</form>
