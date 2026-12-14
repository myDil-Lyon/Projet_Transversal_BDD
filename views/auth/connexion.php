<div class="carte carte--etroite carte--centree">
  <h1>Connexion</h1>
  <?php require dirname(__DIR__) . '/partials/avis_connexion.php'; ?>
  <form method="post" action="/connexion" class="formulaire">
    <?= champ_csrf() ?>
    <label class="champ">E-mail
      <input type="email" name="email" value="<?= ancien($saisie, 'email') ?>" required autocomplete="email" autofocus>
    </label>
    <label class="champ">Mot de passe
      <input type="password" name="mot_de_passe" required autocomplete="current-password">
    </label>
    <button class="bouton" type="submit">Se connecter</button>
  </form>
  <p class="aide">Pas encore de compte ? <a href="/inscription">Créer un compte</a> · <a href="/devenir-fournisseur">Devenir fournisseur</a></p>
</div>
