<h1>Produits</h1>
<?php require __DIR__ . '/_menu.php'; ?>
<?php if ($alertes): ?>
  <details class="carte">
    <summary>Stock faible : <?= pluriel(count($alertes), 'produit') ?></summary>
    <ul>
      <?php foreach ($alertes as $a): ?>
        <li><a href="/admin/produits/<?= (int) $a['id_produit'] ?>"><?= e($a['produit']) ?></a> : <?= (int) $a['stock'] ?> en stock, à commander : <?= (int) $a['quantite_a_commander'] ?></li>
      <?php endforeach; ?>
    </ul>
  </details>
<?php endif; ?>
<?php $aValider = array_filter($produits, static fn ($p) => $p->validation() === 'en_attente'); ?>
<?php if ($aValider): ?>
  <div class="alerte alerte--info"><?= pluriel(count($aValider), 'produit') ?> de fournisseur à valider :
    <?php foreach ($aValider as $p): ?> <a href="/admin/produits/<?= $p->id() ?>"><?= e($p->nom()) ?></a> (<?= e($p->boutique()) ?>)<?php endforeach; ?>
  </div>
<?php endif; ?>
<p><a class="bouton" href="/admin/produits/nouveau">Nouveau produit</a></p>
<table class="tableau">
  <thead><tr><th>Produit</th><th class="masque-mobile">Catégorie</th><th class="nombre">Prix</th><th class="nombre">Stock</th><th>État</th></tr></thead>
  <tbody>
    <?php foreach ($produits as $p): ?>
      <tr class="<?= $p->actif() ? '' : 'ligne-inactive' ?>">
        <td><a href="/admin/produits/<?= $p->id() ?>"><?= e($p->nom()) ?></a></td>
        <td class="masque-mobile"><?= e($p->categorie()) ?></td>
        <td class="nombre"><?= euros($p->prix()) ?></td>
        <td class="nombre <?= $p->stock() === 0 ? 'dispo--rupture' : ($p->stock() < 10 ? 'dispo--faible' : '') ?>"><?= $p->stock() ?></td>
        <td><span class="badge badge--<?= e($p->validation()) ?>"><?= e($p->etat()) ?></span></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<p class="aide"><?= pluriel(count($produits), 'produit') ?></p>
