<h1>Tableau de bord</h1>
<?php require __DIR__ . '/_menu.php'; $i = $indicateurs; ?>

<div class="indicateurs">
  <div class="indicateur"><span>Chiffre d'affaires du jour</span><strong><?= euros($i['ca_jour'] ?? 0) ?></strong></div>
  <div class="indicateur"><span>Chiffre d'affaires du mois</span><strong><?= euros($i['ca_mois'] ?? 0) ?></strong></div>
  <a class="indicateur" href="/admin/commandes?statut=payee"><span>Commandes à expédier</span><strong><?= (int) ($i['commandes_a_expedier'] ?? 0) ?></strong></a>
  <a class="indicateur" href="/admin/commandes?statut=en_attente"><span>En attente de paiement</span><strong><?= (int) ($i['commandes_en_attente'] ?? 0) ?></strong></a>
  <a class="indicateur" href="/admin/commandes?statut=expediee"><span>En cours de livraison</span><strong><?= (int) ($i['commandes_en_livraison'] ?? 0) ?></strong></a>
  <a class="indicateur" href="/admin/rapports"><span>Produits en rupture</span><strong><?= (int) ($i['produits_en_rupture'] ?? 0) ?></strong></a>
  <a class="indicateur" href="/admin/rapports"><span>Stock faible (moins de 10)</span><strong><?= (int) ($i['produits_stock_faible'] ?? 0) ?></strong></a>
  <a class="indicateur" href="/admin/utilisateurs"><span>Clients actifs</span><strong><?= (int) ($i['clients_actifs'] ?? 0) ?></strong></a>
  <a class="indicateur" href="/admin/avis"><span>Avis</span><strong><?= (int) ($i['nb_avis'] ?? 0) ?></strong></a>
</div>

<div class="grille-2">
  <section class="carte">
    <h2>Commandes à expédier</h2>
    <?php if (!$aExpedier): ?><p class="vide">Rien à expédier.</p><?php endif; ?>
    <?php foreach ($aExpedier as $c): ?>
      <p><a href="/admin/commandes/<?= $c->id() ?>">N° <?= $c->id() ?></a> · <?= e($c->client()) ?> · <?= euros($c->montantTotal()) ?></p>
    <?php endforeach; ?>
  </section>
  <section class="carte">
    <h2>Ruptures et stock faible (moins de 10)</h2>
    <?php if (!$alertes): ?><p class="vide">Aucune alerte.</p><?php endif; ?>
    <?php foreach ($alertes as $a): ?>
      <p><a href="/admin/produits/<?= (int) $a['id_produit'] ?>"><?= e($a['produit']) ?></a> :
        <span class="dispo dispo--<?= $a['niveau'] === 'CRITIQUE' ? 'rupture' : 'faible' ?>"><?= (int) $a['stock'] ?> en stock</span></p>
    <?php endforeach; ?>
  </section>
</div>
