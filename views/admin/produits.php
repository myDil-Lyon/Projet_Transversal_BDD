<h1>Produits</h1>
<?php require __DIR__ . '/_menu.php'; ?>
<form method="get" action="/admin/produits" class="outils">
  <input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Nom du produit">
  <select name="categorie">
    <option value="">Toutes les catégories</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= $c->id() ?>" <?= $idCategorie === $c->id() ? 'selected' : '' ?>><?= e($c->nom()) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="bouton bouton--secondaire" type="submit">Filtrer</button>
  <a class="bouton outils__compte" href="/admin/produits/nouveau">Nouveau produit</a>
</form>
<table class="tableau">
  <thead><tr><th>Produit</th><th class="masque-mobile">Catégorie</th><th class="nombre">Prix</th><th class="nombre">Stock</th><th>État</th></tr></thead>
  <tbody>
    <?php foreach ($produits as $p): ?>
      <tr class="<?= $p->actif() ? '' : 'ligne-inactive' ?>">
        <td><a href="/admin/produits/<?= $p->id() ?>"><?= e($p->nom()) ?></a></td>
        <td class="masque-mobile"><?= e($p->categorie()) ?></td>
        <td class="nombre"><?= euros($p->prix()) ?></td>
        <td class="nombre <?= $p->stock() === 0 ? 'dispo--rupture' : ($p->stock() < 10 ? 'dispo--faible' : '') ?>"><?= $p->stock() ?></td>
        <td><?= $p->actif() ? 'En vente' : 'Retiré' ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<p class="aide"><?= pluriel(count($produits), 'produit') ?></p>
