<?php /** @var App\Models\Utilisateur $client */ ?>
<h1>Bonjour <?= e($client->prenom()) ?></h1>
<?php require __DIR__ . '/_menu.php'; ?>

<div class="grille-2">
  <section class="carte">
    <h2>Mon profil</h2>
    <form method="post" action="/mon-compte/profil" class="formulaire">
      <?= champ_csrf() ?>
      <div class="grille-2">
        <label class="champ">Prénom <input type="text" name="prenom" value="<?= ancien($saisie, 'prenom', $client->prenom()) ?>" required maxlength="100"></label>
        <label class="champ">Nom <input type="text" name="nom" value="<?= ancien($saisie, 'nom', $client->nom()) ?>" required maxlength="100"></label>
      </div>
      <label class="champ">E-mail <input type="email" value="<?= e($client->email()) ?>" disabled></label>
      <label class="champ">Téléphone <input type="tel" name="telephone" value="<?= ancien($saisie, 'telephone', (string) $client->telephone()) ?>" maxlength="20"></label>
      <button class="bouton" type="submit">Enregistrer</button>
    </form>
    <p class="aide">Client depuis le <?= date_fr($client->dateCreation()) ?></p>
  </section>

  <section class="carte">
    <h2>Mot de passe</h2>
    <form method="post" action="/mon-compte/mot-de-passe" class="formulaire">
      <?= champ_csrf() ?>
      <label class="champ">Mot de passe actuel <input type="password" name="ancien_mot_de_passe" required autocomplete="current-password"></label>
      <label class="champ">Nouveau mot de passe <input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password"></label>
      <label class="champ">Confirmer <input type="password" name="mot_de_passe_confirmation" required minlength="8" autocomplete="new-password"></label>
      <button class="bouton bouton--secondaire" type="submit">Changer le mot de passe</button>
    </form>
  </section>
</div>

<section class="section">
  <h2>Dernières commandes</h2>
  <?php $commandesAffichees = $commandes; require __DIR__ . '/_liste_commandes.php'; ?>
  <p><a href="/mon-compte/commandes">Toutes mes commandes</a></p>
</section>
