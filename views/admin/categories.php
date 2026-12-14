<h1>Catégories</h1>
<?php require __DIR__ . '/_menu.php'; ?>
<table class="tableau">
  <thead><tr><th>Nom et description</th><th class="nombre">Produits en vente</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($categories as $c): ?>
      <tr>
        <td colspan="3">
          <form method="post" action="/admin/categories/<?= $c->id() ?>" class="formulaire formulaire--ligne">
            <?= champ_csrf() ?>
            <input type="text" name="nom" value="<?= e($c->nom()) ?>" required maxlength="100" aria-label="Nom">
            <input type="text" name="description" value="<?= e($c->description()) ?>" maxlength="500" aria-label="Description" class="large">
            <span class="aide"><?= pluriel($c->nbProduits(), 'produit') ?></span>
            <button class="bouton bouton--secondaire" type="submit">Enregistrer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<section class="carte carte--etroite">
  <h2>Nouvelle catégorie</h2>
  <form method="post" action="/admin/categories" class="formulaire">
    <?= champ_csrf() ?>
    <label class="champ">Nom <input type="text" name="nom" required maxlength="100"></label>
    <label class="champ">Description <input type="text" name="description" maxlength="500"></label>
    <button class="bouton" type="submit">Créer</button>
  </form>
</section>
