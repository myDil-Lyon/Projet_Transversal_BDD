<?php
/** @var App\Models\Produit|null $produit */
$valeurs = $saisie ?: ($produit ? ['id_categorie' => $produit->idCategorie(), 'nom' => $produit->nom(),
    'description' => $produit->description(), 'image_url' => $produit->imageUrl(),
    'prix' => number_format($produit->prix(), 2, '.', ''), 'stock' => $produit->stock()] : []);
?>
<nav class="fil-ariane"><a href="/fournisseur">Ma boutique</a> › <?= e($produit?->nom() ?? 'Nouveau produit') ?></nav>
<h1><?= e($produit?->nom() ?? 'Nouveau produit') ?></h1>
<?php if ($produit): ?><p><span class="badge badge--<?= e($produit->validation()) ?>"><?= e($produit->etat()) ?></span>
  <?php if ($produit->motifRefus()): ?> Motif : <?= e($produit->motifRefus()) ?><?php endif; ?></p><?php endif; ?>

<form method="post" action="/fournisseur/produits<?= $produit ? '/' . $produit->id() : '' ?>" class="formulaire carte carte--etroite">
  <?= champ_csrf() ?>
  <?php require dirname(__DIR__) . '/admin/_form_produit.php'; ?>
  <div class="grille-2">
    <label class="champ">Prix (€) <input type="text" name="prix" inputmode="decimal" value="<?= e($valeurs['prix'] ?? '') ?>" required></label>
    <label class="champ">Stock <input type="number" name="stock" min="0" value="<?= e($valeurs['stock'] ?? '0') ?>" required></label>
  </div>
  <p class="encadre">Chaque nouveau produit est validé par un administrateur. Changer la fiche ou le prix le
    renvoie en validation (il n'est plus visible pendant ce temps). Changer seulement le stock ne le retire pas.</p>
  <button class="bouton" type="submit"><?= $produit ? 'Enregistrer' : 'Envoyer pour validation' ?></button>
</form>
