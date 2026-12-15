<?php /** @var array{nom_boutique: string, statut: string}|null $boutique */ ?>
<h1><?= e($boutique['nom_boutique'] ?? 'Ma boutique') ?></h1>
<?php if ($manquants && ($boutique['statut'] ?? '') !== 'refuse'): ?>
  <div class="alerte alerte--info">Votre dossier est incomplet : il manque
    <?= e(implode(', ', array_map(fn ($t) => mb_strtolower($t->libelle()), $manquants))) ?>.
    <a href="/fournisseur/dossier">Déposer mes pièces</a></div>
<?php endif; ?>
<?php if (($boutique['statut'] ?? '') === 'en_attente'): ?>
  <div class="alerte alerte--info">Votre demande est en attente de la décision d'un administrateur.
    Vous pourrez ajouter des produits dès que la boutique sera approuvée.</div>
<?php elseif (($boutique['statut'] ?? '') !== 'approuve'): ?>
  <div class="alerte alerte--erreur">Votre demande n'a pas été retenue.</div>
<?php else: ?>
  <p><a class="bouton" href="/fournisseur/produits/nouveau">Nouveau produit</a>
    <a class="bouton bouton--secondaire" href="/fournisseur/dossier">Mon dossier</a></p>
  <?php if (!$produits): ?>
    <p class="vide">Aucun produit pour le moment.</p>
  <?php else: ?>
    <table class="tableau">
      <thead><tr><th>Produit</th><th class="masque-mobile">Catégorie</th><th class="nombre">Prix</th><th class="nombre">Stock</th><th>État</th></tr></thead>
      <tbody>
        <?php foreach ($produits as $p): ?>
          <tr>
            <td><a href="/fournisseur/produits/<?= $p->id() ?>"><?= e($p->nom()) ?></a>
              <?php if ($p->motifRefus()): ?><br><span class="aide">Motif du refus : <?= e($p->motifRefus()) ?></span><?php endif; ?></td>
            <td class="masque-mobile"><?= e($p->categorie()) ?></td>
            <td class="nombre"><?= euros($p->prix()) ?></td>
            <td class="nombre"><?= $p->stock() ?></td>
            <td><span class="badge badge--<?= e($p->validation()) ?>"><?= e($p->etat()) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
<?php endif; ?>
