<h1>Fournisseurs</h1>
<?php require __DIR__ . '/_menu.php'; ?>

<?php if (!$fournisseurs): ?><p class="vide">Aucun fournisseur.</p><?php else: ?>
  <table class="tableau">
    <thead><tr><th>Boutique</th><th>Contact</th><th>Statut</th><th>Dossier</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($fournisseurs as $f): ?>
        <tr>
          <td><strong><?= e($f->boutique()) ?></strong><br><span class="aide">depuis le <?= date_fr($f->dateDemande()) ?></span>
            <?php if ($f->justification()): ?><br><span class="aide"><?= nl2br(e($f->justification())) ?></span><?php endif; ?></td>
          <td><?= e($f->nomComplet()) ?><br><span class="aide"><?= e($f->email()) ?></span></td>
          <td><span class="badge badge--<?= e($f->statut()) ?>"><?= e(match ($f->statut()) {
                'en_attente' => 'À examiner', 'approuve' => 'Approuvé', default => 'Refusé' }) ?></span></td>
          <td>
            <?php foreach ($pieces[$f->id()] ?? [] as $p): ?>
              <a href="/admin/justificatifs/<?= $p->id() ?>" target="_blank" rel="noopener"><?= e($p->type()->libelle()) ?></a><br>
            <?php endforeach; ?>
            <?php if ($f->piecesManquantes()): ?><span class="aide">Manque : <?= e($f->piecesManquantes()) ?></span>
            <?php else: ?><span class="aide">Complet</span><?php endif; ?>
          </td>
          <td>
            <?php if ($f->statut() === 'en_attente'): ?>
              <form method="post" action="/admin/fournisseurs/<?= $f->id() ?>/decision" class="actions-ligne">
                <?= champ_csrf() ?>
                <button class="bouton" type="submit" name="decision" value="approuver">Approuver</button>
                <button class="bouton bouton--danger" type="submit" name="decision" value="refuser">Refuser</button>
              </form>
            <?php elseif ($f->invitationEnAttente()): ?>
              <form method="post" action="/admin/fournisseurs/<?= $f->id() ?>/relance">
                <?= champ_csrf() ?>
                <button class="bouton bouton--secondaire" type="submit">Renvoyer l'invitation</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<section class="section">
  <h2>Inviter un fournisseur</h2>
  <form method="post" action="/admin/fournisseurs" class="formulaire carte carte--etroite">
    <?= champ_csrf() ?>
    <div class="grille-2">
      <label class="champ">Prénom <input type="text" name="prenom" value="<?= ancien($saisie, 'prenom') ?>" required maxlength="100"></label>
      <label class="champ">Nom <input type="text" name="nom" value="<?= ancien($saisie, 'nom') ?>" required maxlength="100"></label>
    </div>
    <label class="champ">E-mail <input type="email" name="email" value="<?= ancien($saisie, 'email') ?>" required maxlength="255"></label>
    <label class="champ">Nom de la boutique <input type="text" name="boutique" value="<?= ancien($saisie, 'boutique') ?>" required maxlength="150"></label>
    <button class="bouton" type="submit">Envoyer l'invitation</button>
  </form>
</section>
