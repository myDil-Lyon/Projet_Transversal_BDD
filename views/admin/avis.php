<h1>Avis clients</h1>
<?php require __DIR__ . '/_menu.php'; ?>
<?php if (!$avis): ?><p class="vide">Aucun avis.</p><?php else: ?>
<table class="tableau">
  <thead><tr><th>Date</th><th>Produit</th><th class="masque-mobile">Auteur</th><th>Note</th><th>Commentaire</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($avis as $a): ?>
      <tr>
        <td><?= date_fr($a->dateAvis()) ?></td>
        <td><?php if ($a->produitEnVente()): ?><a href="/produit/<?= (int) $a->idProduit() ?>#avis"><?= e($a->produit()) ?></a>
          <?php else: ?><?= e($a->produit()) ?><br><span class="aide">N'est plus en vente</span><?php endif; ?></td>
        <td class="masque-mobile"><?= e($a->auteur()) ?></td>
        <td class="note"><?= etoiles($a->note()) ?></td>
        <td><?= e($a->commentaire() ?? '') ?></td>
        <td>
          <form method="post" action="/admin/avis/<?= (int) $a->idUtilisateur() ?>/<?= (int) $a->idProduit() ?>/supprimer"
                onsubmit="return confirm('Supprimer cet avis ?');">
            <?= champ_csrf() ?>
            <button class="lien-bouton lien-bouton--danger" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
