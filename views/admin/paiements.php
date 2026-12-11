<h1>Paiements</h1>
<?php require __DIR__ . '/_menu.php'; ?>
<p class="aide">Les numéros de carte ne sont jamais stockés : seuls les 4 derniers chiffres et le jeton du prestataire sont conservés.</p>
<?php if (!$paiements): ?><p class="vide">Aucun paiement.</p><?php else: ?>
<table class="tableau">
  <thead><tr><th>Date</th><th>Commande</th><th class="masque-mobile">Méthode</th><th class="masque-mobile">Carte</th><th>Statut</th><th class="nombre">Montant</th></tr></thead>
  <tbody>
    <?php foreach ($paiements as $p): ?>
      <tr>
        <td><?= date_fr($p->datePaiement(), true) ?></td>
        <td><a href="/admin/commandes/<?= $p->idCommande() ?>">N° <?= $p->idCommande() ?></a></td>
        <td class="masque-mobile"><?= e($p->methode()->libelle()) ?></td>
        <td class="masque-mobile"><?= e($p->carteMasquee() ?? '—') ?></td>
        <td><?= e($p->statut()->libelle()) ?></td>
        <td class="nombre"><?= euros($p->montant()) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
