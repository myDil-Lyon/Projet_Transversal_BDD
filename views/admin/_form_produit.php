<label class="champ">Catégorie
  <select name="id_categorie" required>
    <?php foreach ($categories as $c): ?>
      <option value="<?= $c->id() ?>" <?= (int) ($valeurs['id_categorie'] ?? 0) === $c->id() ? 'selected' : '' ?>><?= e($c->nom()) ?></option>
    <?php endforeach; ?>
  </select>
</label>
<label class="champ">Nom <input type="text" name="nom" value="<?= e($valeurs['nom'] ?? '') ?>" required maxlength="150"></label>
<label class="champ">Description <textarea name="description" rows="3"><?= e($valeurs['description'] ?? '') ?></textarea></label>
<label class="champ">Image (chemin commençant par / ou URL https)
  <input type="text" name="image_url" value="<?= e($valeurs['image_url'] ?? '') ?>" maxlength="255" placeholder="/img/produits/12.jpg">
</label>
