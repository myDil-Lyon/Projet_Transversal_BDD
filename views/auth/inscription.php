<div class="carte carte--etroite carte--centree">
  <h1>Créer un compte</h1>
  <?php require dirname(__DIR__) . '/partials/avis_connexion.php'; ?>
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
    <?php require dirname(__DIR__) . '/partials/mot_de_passe.php'; ?>
    <button class="bouton" type="submit">Créer mon compte</button>
  </form>
  <p class="aide">Déjà inscrit ? <a href="/connexion">Se connecter</a> · Vous vendez des produits ? <a href="/devenir-fournisseur">Devenir fournisseur</a></p>
  <p class="aide">Vos données : <a href="/securite">sécurité et données</a>.</p>
</div>
