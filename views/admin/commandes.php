<h1>Commandes</h1>
<?php require __DIR__ . '/_menu.php'; ?>
<div class="outils">
  <nav class="filtres" aria-label="Filtrer par statut">
    <a href="/admin/commandes" class="<?= $statut === null ? 'actif' : '' ?>">Toutes</a>
    <?php foreach ($statuts as $s): ?>
      <a href="/admin/commandes?statut=<?= e($s->value) ?>" class="<?= $statut === $s ? 'actif' : '' ?>"><?= e($s->libelle()) ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="get" action="/admin/commandes/export" class="formulaire formulaire--ligne outils__compte">
    <label>Du <input type="date" name="debut" value="<?= date('Y-m-01') ?>"></label>
    <label>au <input type="date" name="fin" value="<?= date('Y-m-d') ?>"></label>
    <button class="bouton bouton--secondaire" type="submit">Exporter en CSV</button>
  </form>
</div>
<?php if (!$commandes): ?><p class="vide">Aucune commande.</p><?php else: ?>
<table class="tableau">
  <thead><tr><th>N°</th><th>Date</th><th>Client</th><th>Statut</th><th class="nombre">Montant</th></tr></thead>
  <tbody>
    <?php foreach ($commandes as $c): ?>
      <tr>
        <td><a href="/admin/commandes/<?= $c->id() ?>"><?= $c->id() ?></a></td>
        <td><?= date_fr($c->dateCommande(), true) ?></td>
        <td><?= e($c->client()) ?></td>
        <td><span class="badge badge--<?= e($c->statut()->value) ?>"><?= e($c->statut()->libelle()) ?></span></td>
        <td class="nombre"><?= euros($c->montantTotal()) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
