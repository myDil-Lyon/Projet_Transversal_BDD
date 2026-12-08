<form method="post" action="/mon-compte/adresses" class="formulaire">
  <?= champ_csrf() ?>
  <input type="hidden" name="retour" value="<?= e($retour ?? '/mon-compte/adresses') ?>">
  <label class="champ">Libellé
    <input type="text" name="libelle" value="<?= ancien($saisie, 'libelle') ?>" maxlength="50" placeholder="Domicile, Travail…">
  </label>
  <label class="champ">Rue
    <input type="text" name="rue" value="<?= ancien($saisie, 'rue') ?>" required maxlength="255" autocomplete="street-address">
  </label>
  <div class="grille-2">
    <label class="champ">Code postal
      <input type="text" name="code_postal" value="<?= ancien($saisie, 'code_postal') ?>" required maxlength="10" autocomplete="postal-code">
    </label>
    <label class="champ">Ville
      <input type="text" name="ville" value="<?= ancien($saisie, 'ville') ?>" required maxlength="100" autocomplete="address-level2">
    </label>
  </div>
  <label class="champ">Pays
    <input type="text" name="pays" value="<?= ancien($saisie, 'pays', 'France') ?>" maxlength="100" autocomplete="country-name">
  </label>
  <button class="bouton bouton--secondaire" type="submit">Ajouter l'adresse</button>
</form>
