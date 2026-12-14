<h1>Mes commandes</h1>
<?php if (!$commandes): ?>
  <p class="vide">Aucune commande pour le moment. <a href="/">Découvrir le catalogue</a></p>
<?php else: ?>
  <table class="tableau">
    <thead><tr><th>N°</th><th>Date</th><th>Statut</th><th class="masque-mobile">Livraison</th><th class="nombre">Total</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($commandes as $c): ?>
        <tr>
          <td><?= $c->id() ?></td>
          <td><?= date_fr($c->dateCommande()) ?></td>
          <td><span class="badge badge--<?= e($c->statut()->value) ?>"><?= e($c->statut()->libelle()) ?></span></td>
          <td class="masque-mobile"><?= e($c->livraison()->statut()?->libelle() ?? '') ?></td>
          <td class="nombre"><?= euros($c->montantTotal()) ?></td>
          <td><a href="/mon-compte/commandes/<?= $c->id() ?>">Détail</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
