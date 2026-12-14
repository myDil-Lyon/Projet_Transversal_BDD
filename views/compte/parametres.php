<?php /** @var array{nom_boutique: string, statut: string}|null $boutique */
$u = $utilisateurConnecte; ?>
<h1>Paramètres</h1>

<div class="grille-2">
  <section class="carte">
    <h2>Mes informations</h2>
    <form method="post" action="/mon-compte/parametres/profil" class="formulaire">
      <?= champ_csrf() ?>
      <label class="champ">Prénom <input type="text" name="prenom" value="<?= ancien($saisie, 'prenom', $u['prenom']) ?>" required maxlength="100" autocomplete="given-name"></label>
      <label class="champ">Nom <input type="text" name="nom" value="<?= ancien($saisie, 'nom', $u['nom']) ?>" required maxlength="100" autocomplete="family-name"></label>
      <label class="champ">E-mail <input type="email" name="email" value="<?= ancien($saisie, 'email', $u['email']) ?>" required maxlength="255" autocomplete="email"></label>
      <label class="champ">Mot de passe actuel <input type="password" name="ancien_mot_de_passe" required autocomplete="current-password"></label>
      <button class="bouton" type="submit">Enregistrer</button>
    </form>
  </section>

  <section class="carte">
    <h2>Changer de mot de passe</h2>
    <form method="post" action="/mon-compte/parametres/mot-de-passe" class="formulaire">
      <?= champ_csrf() ?>
      <label class="champ">Mot de passe actuel <input type="password" name="ancien_mot_de_passe" required autocomplete="current-password"></label>
      <?php $libelle = 'Nouveau mot de passe'; require dirname(__DIR__) . '/partials/mot_de_passe.php'; ?>
      <button class="bouton" type="submit">Changer le mot de passe</button>
    </form>
  </section>

  <?php if (($boutique['statut'] ?? '') === 'approuve'): ?>
    <section class="carte">
      <h2>Ma boutique</h2>
      <form method="post" action="/mon-compte/parametres/boutique" class="formulaire">
        <?= champ_csrf() ?>
        <label class="champ">Nom de la boutique <input type="text" name="boutique" value="<?= ancien($saisie, 'boutique', $boutique['nom_boutique']) ?>" required maxlength="150"></label>
        <button class="bouton" type="submit">Renommer</button>
      </form>
    </section>
  <?php endif; ?>
</div>
