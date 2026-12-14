<?php // Choix d'un mot de passe : la politique est affichée et vérifiée en direct (et revérifiée en PHP). ?>
<label class="champ"><?= e($libelle ?? 'Mot de passe') ?>
  <input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password"
         data-mdp-nouveau aria-describedby="regles-mdp">
</label>
<ul class="regles-mdp" id="regles-mdp">
  <li data-regle="longueur">8 caractères au moins (72 au plus)</li>
  <li data-regle="lettre">au moins une lettre</li>
  <li data-regle="chiffre">au moins un chiffre</li>
</ul>
<label class="champ">Confirmer le mot de passe
  <input type="password" name="mot_de_passe_confirmation" required minlength="8" autocomplete="new-password" data-mdp-confirme>
  <small class="correspondance" data-correspondance aria-live="polite"></small>
</label>
