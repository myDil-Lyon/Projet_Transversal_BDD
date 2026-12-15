<?php
/** @var array{nom_boutique: string, statut: string}|null $boutique */
/** @var list<App\Models\Justificatif> $pieces */
/** @var list<App\Models\TypeJustificatif> $manquants */
?>
<h1>Mon dossier</h1>
<p class="aide">Votre demande pour « <?= e($boutique['nom_boutique'] ?? '') ?> » ne peut être approuvée que si le dossier est complet.
  Formats acceptés : PDF, PNG ou JPEG, 2 Mo au plus par pièce.</p>

<?php if ($manquants): ?>
  <div class="alerte alerte--info">Pièces manquantes : <?= e(implode(', ', array_map(fn ($t) => mb_strtolower($t->libelle()), $manquants))) ?>.</div>
<?php else: ?>
  <div class="alerte alerte--succes">Votre dossier est complet.</div>
<?php endif; ?>

<?php if ($pieces): ?>
  <table class="tableau">
    <thead><tr><th>Pièce</th><th>Fichier</th><th class="nombre">Taille</th><th>Déposée le</th></tr></thead>
    <tbody>
      <?php foreach ($pieces as $p): ?>
        <tr>
          <td><?= e($p->type()->libelle()) ?></td>
          <td><?= e($p->nomFichier()) ?><br><span class="aide">SHA-256 : <?= e(substr($p->empreinte(), 0, 16)) ?>…</span></td>
          <td class="nombre"><?= e(number_format($p->taille() / 1024, 0, ',', ' ')) ?> Ko</td>
          <td><?= date_fr($p->dateDepot(), true) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<section class="section">
  <h2>Déposer ou remplacer une pièce</h2>
  <form method="post" action="/fournisseur/dossier" enctype="multipart/form-data" class="formulaire carte carte--etroite">
    <?= champ_csrf() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
    <label class="champ">Extrait Kbis <input type="file" name="piece_kbis" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg"></label>
    <label class="champ">Pièce d'identité <input type="file" name="piece_identite" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg"></label>
    <button class="bouton" type="submit">Envoyer</button>
  </form>
</section>
<p><a href="/fournisseur">Retour à ma boutique</a></p>
