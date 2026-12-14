<div class="carte carte--etroite carte--centree">
  <h1>Devenir fournisseur</h1>
  <p class="aide">Votre demande est lue par un administrateur. Une fois la boutique approuvée,
    chaque produit ajouté est encore validé avant d'être mis en ligne.</p>
  <?php require dirname(__DIR__) . '/partials/avis_connexion.php'; ?>
  <form method="post" action="/devenir-fournisseur" class="formulaire">
    <?= champ_csrf() ?>
    <div class="grille-2">
      <label class="champ">Prénom <input type="text" name="prenom" value="<?= ancien($saisie, 'prenom') ?>" required maxlength="100" autocomplete="given-name"></label>
      <label class="champ">Nom <input type="text" name="nom" value="<?= ancien($saisie, 'nom') ?>" required maxlength="100" autocomplete="family-name"></label>
    </div>
    <label class="champ">E-mail <input type="email" name="email" value="<?= ancien($saisie, 'email') ?>" required maxlength="255" autocomplete="email"></label>
    <label class="champ">Nom de la boutique <input type="text" name="boutique" value="<?= ancien($saisie, 'boutique') ?>" required maxlength="150"></label>
    <label class="champ">Votre activité, et pourquoi vendre ici
      <textarea name="justification" rows="4" required minlength="20" maxlength="1000" data-compter><?= ancien($saisie, 'justification') ?></textarea>
    </label>
    <?php require dirname(__DIR__) . '/partials/mot_de_passe.php'; ?>
    <button class="bouton" type="submit">Envoyer ma demande</button>
  </form>
  <p class="aide">Déjà inscrit ? <a href="/connexion">Se connecter</a></p>
</div>
