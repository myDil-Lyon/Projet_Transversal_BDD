<?php
// Le site n'avertit que s'il est réellement servi sans chiffrement, hors du PC de développement.
$hote = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0];
if (empty($_SERVER['HTTPS']) && !in_array($hote, ['localhost', '127.0.0.1'], true)): ?>
  <p class="avis-securite"><strong>Connexion non chiffrée (HTTP).</strong> Site de démonstration : n'utilisez pas
    un mot de passe servant ailleurs. <a href="/securite">En savoir plus</a></p>
<?php endif; ?>
