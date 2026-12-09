<?php /** @var App\Models\Produit $produit */ ?>
<nav class="fil-ariane"><a href="/admin/produits">Produits</a> › <?= e($produit->nom()) ?></nav>
<h1><?= e($produit->nom()) ?> <?php if (!$produit->actif()): ?><span class="badge badge--annulee">Retiré de la vente</span><?php endif; ?></h1>
<?php require __DIR__ . '/_menu.php'; ?>

<div class="grille-2">
  <section class="carte">
    <h2>Fiche</h2>
    <form method="post" action="/admin/produits/<?= $produit->id() ?>" class="formulaire">
      <?= champ_csrf() ?>
      <?php $valeurs = ['id_categorie' => $produit->idCategorie(), 'nom' => $produit->nom(),
                        'description' => $produit->description(), 'image_url' => $produit->imageUrl()];
            require __DIR__ . '/_form_produit.php'; ?>
      <button class="bouton" type="submit">Enregistrer</button>
    </form>
  </section>

  <div>
    <section class="carte">
      <h2>Prix : <?= euros($produit->prix()) ?></h2>
      <form method="post" action="/admin/produits/<?= $produit->id() ?>/prix" class="formulaire formulaire--ligne">
        <?= champ_csrf() ?>
        <input type="text" name="prix" inputmode="decimal" value="<?= e(number_format($produit->prix(), 2, '.', '')) ?>" required aria-label="Nouveau prix">
        <button class="bouton bouton--secondaire" type="submit">Changer le prix</button>
      </form>
      <p class="aide">Les commandes déjà passées gardent leur prix (historique).</p>
    </section>
    <section class="carte">
      <h2>Stock : <?= $produit->stock() ?></h2>
      <form method="post" action="/admin/produits/<?= $produit->id() ?>/stock" class="formulaire formulaire--ligne">
        <?= champ_csrf() ?>
        <input type="number" name="quantite" min="1" required placeholder="Quantité" aria-label="Quantité à ajouter">
        <input type="text" name="motif" maxlength="255" placeholder="Motif (ex. livraison fournisseur)" aria-label="Motif">
        <button class="bouton bouton--secondaire" type="submit">Réapprovisionner</button>
      </form>
    </section>
    <section class="carte">
      <form method="post" action="/admin/produits/<?= $produit->id() ?>/activation">
        <?= champ_csrf() ?>
        <button class="bouton <?= $produit->actif() ? 'bouton--danger' : '' ?>" type="submit">
          <?= $produit->actif() ? 'Retirer de la vente' : 'Remettre en vente' ?></button>
      </form>
      <p class="aide">Un produit déjà vendu n'est jamais supprimé : il est retiré de la vente.</p>
    </section>
  </div>
</div>

<section class="section">
  <h2>Historique du stock et du prix</h2>
  <?php if (!$historique): ?><p class="vide">Aucune modification.</p><?php else: ?>
  <table class="tableau">
    <thead><tr><th>Date</th><th>Type</th><th class="nombre">Avant</th><th class="nombre">Après</th><th>Motif</th></tr></thead>
    <tbody>
      <?php foreach ($historique as $h): $prix = $h->type() === App\Models\TypeModification::Prix; ?>
        <tr>
          <td><?= date_fr($h->dateModification(), true) ?></td>
          <td><?= $prix ? 'Prix' : 'Stock' ?></td>
          <td class="nombre"><?= $prix ? euros($h->ancienneValeur()) : (int) $h->ancienneValeur() ?></td>
          <td class="nombre"><?= $prix ? euros($h->nouvelleValeur()) : (int) $h->nouvelleValeur() ?></td>
          <td><?= e($h->motif()) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
