<h1>Rapports</h1>
<?php require __DIR__ . '/_menu.php'; $total = array_sum(array_map(fn ($v) => (float) $v['chiffre_affaires'], $ventes)); ?>

<section class="section">
  <h2>Ventes par catégorie</h2>
  <form method="get" action="/admin/rapports" class="formulaire formulaire--ligne">
    <label>Mois <input type="number" name="mois" min="1" max="12" value="<?= $mois ?>"></label>
    <label>Année <input type="number" name="annee" min="2000" max="2100" value="<?= $annee ?>"></label>
    <input type="hidden" name="seuil" value="<?= $seuil ?>">
    <button class="bouton bouton--secondaire" type="submit">Afficher</button>
  </form>
  <?php if ($erreur): ?><p class="alerte alerte--erreur"><?= e($erreur) ?></p><?php endif; ?>
  <table class="tableau">
    <thead><tr><th>Catégorie</th><th class="nombre">Commandes</th><th class="nombre">Articles vendus</th><th class="nombre">Chiffre d'affaires</th></tr></thead>
    <tbody>
      <?php foreach ($ventes as $v): ?>
        <tr>
          <td><?= e($v['categorie']) ?></td>
          <td class="nombre"><?= (int) $v['nb_commandes'] ?></td>
          <td class="nombre"><?= (int) $v['articles_vendus'] ?></td>
          <td class="nombre"><?= euros($v['chiffre_affaires']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3">Total</th><th class="nombre"><?= euros($total) ?></th></tr></tfoot>
  </table>
  <p class="aide">Commandes payées, expédiées ou livrées uniquement (procédure à curseur rapportVentesMensuel).</p>
</section>

<section class="section">
  <h2>Alertes de stock</h2>
  <form method="get" action="/admin/rapports" class="formulaire formulaire--ligne">
    <label>Seuil <input type="number" name="seuil" min="1" value="<?= $seuil ?>"></label>
    <input type="hidden" name="mois" value="<?= $mois ?>"><input type="hidden" name="annee" value="<?= $annee ?>">
    <button class="bouton bouton--secondaire" type="submit">Afficher</button>
  </form>
  <?php if (!$alertes): ?><p class="vide">Aucun produit sous le seuil.</p><?php else: ?>
  <table class="tableau">
    <thead><tr><th>Produit</th><th>Catégorie</th><th class="nombre">Stock</th><th>Niveau</th><th class="nombre">À commander</th></tr></thead>
    <tbody>
      <?php foreach ($alertes as $a): ?>
        <tr>
          <td><a href="/admin/produits/<?= (int) $a['id_produit'] ?>"><?= e($a['produit']) ?></a></td>
          <td><?= e($a['categorie']) ?></td>
          <td class="nombre"><?= (int) $a['stock'] ?></td>
          <td><span class="dispo dispo--<?= $a['niveau'] === 'CRITIQUE' ? 'rupture' : 'faible' ?>"><?= $a['niveau'] === 'CRITIQUE' ? 'Critique' : 'Faible' ?></span></td>
          <td class="nombre"><?= (int) $a['quantite_a_commander'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
