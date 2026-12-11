<div class="carte carte--etroite carte--centree">
  <h1>Créer un compte</h1>
  <form method="post" action="/inscription" class="formulaire">
    <?= champ_csrf() ?>
    <div class="grille-2">
      <label class="champ">Prénom
        <input type="text" name="prenom" value="<?= ancien($saisie, 'prenom') ?>" required maxlength="100" autocomplete="given-name">
      </label>
      <label class="champ">Nom
        <input type="text" name="nom" value="<?= ancien($saisie, 'nom') ?>" required maxlength="100" autocomplete="family-name">
      </label>
    </div>
    <label class="champ">E-mail
      <input type="email" name="email" value="<?= ancien($saisie, 'email') ?>" required maxlength="255" autocomplete="email">
    </label>
    <label class="champ">Mot de passe
      <input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password">
      <small>8 caractères au moins, dont une lettre et un chiffre.</small>
    </label>
    <label class="champ">Confirmer le mot de passe
      <input type="password" name="mot_de_passe_confirmation" required minlength="8" autocomplete="new-password">
    </label>
    <button class="bouton" type="submit">Créer mon compte</button>
  </form>
  <p class="aide">Déjà inscrit ? <a href="/connexion">Se connecter</a></p>
</div>
