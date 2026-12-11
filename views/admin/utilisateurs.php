<?php use App\Models\Role; $moi = $utilisateurConnecte['id'] ?? 0; ?>
<h1>Comptes</h1>
<?php require __DIR__ . '/_menu.php'; ?>
<table class="tableau">
  <thead><tr><th>Nom</th><th>E-mail</th><th class="masque-mobile">Inscrit le</th><th class="nombre">Commandes</th><th>Rôle</th><th>État</th></tr></thead>
  <tbody>
    <?php foreach ($utilisateurs as $u): $soi = $u->id() === (int) $moi; ?>
      <tr class="<?= $u->actif() ? '' : 'ligne-inactive' ?>">
        <td><?= e($u->nomComplet()) ?></td>
        <td><?= e($u->email()) ?></td>
        <td class="masque-mobile"><?= $u->dateCreation() ? date_fr($u->dateCreation()) : '' ?></td>
        <td class="nombre"><?= $u->nbCommandes() ?></td>
        <td>
          <?php if ($soi): ?><?= e($u->role()->libelle()) ?> (vous)<?php else: ?>
          <form method="post" action="/admin/utilisateurs/<?= $u->id() ?>/role" class="formulaire--ligne">
            <?= champ_csrf() ?>
            <select name="role" aria-label="Rôle" onchange="this.form.submit()">
              <?php foreach (Role::cases() as $r): ?>
                <option value="<?= e($r->value) ?>" <?= $u->role() === $r ? 'selected' : '' ?>><?= e($r->libelle()) ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button type="submit">OK</button></noscript>
          </form>
          <?php endif; ?>
        </td>
        <td>
          <?php if (!$soi): ?>
          <form method="post" action="/admin/utilisateurs/<?= $u->id() ?>/activation">
            <?= champ_csrf() ?>
            <button class="lien-bouton <?= $u->actif() ? 'lien-bouton--danger' : '' ?>" type="submit"><?= $u->actif() ? 'Désactiver' : 'Réactiver' ?></button>
          </form>
          <?php else: ?>Actif<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
