<div class="carte carte--etroite carte--centree">
  <h1>Activer mon compte fournisseur</h1>
  <p class="aide">Choisissez votre mot de passe. Le lien d'invitation ne sert qu'une fois et expire après 7 jours.</p>
  <?php require dirname(__DIR__) . '/partials/avis_connexion.php'; ?>
  <form method="post" action="/invitation" class="formulaire">
    <?= champ_csrf() ?>
    <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
    <?php require dirname(__DIR__) . '/partials/mot_de_passe.php'; ?>
    <button class="bouton" type="submit">Activer mon compte</button>
  </form>
</div>
