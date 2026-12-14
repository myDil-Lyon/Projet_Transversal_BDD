<div class="page-texte">
  <h1>Sécurité et données</h1>
  <p class="aide">Comptoir est un site de démonstration (projet d'école). Aucun paiement réel n'est effectué.</p>

  <h2>Votre mot de passe</h2>
  <ul>
    <li>8 caractères au moins, avec une lettre et un chiffre.</li>
    <li>Il est enregistré sous forme d'empreinte (bcrypt) : personne ne peut le relire, pas même l'administrateur.</li>
    <li>N'utilisez pas un mot de passe qui sert sur un autre site.</li>
  </ul>

  <h2>Vos données</h2>
  <ul>
    <li>Compte : nom, prénom, e-mail. Commande : adresse de livraison et articles.</li>
    <li>Paiement : les 4 derniers chiffres de la carte seulement, jamais le numéro complet ni le code.</li>
    <li>Le panier reste dans votre navigateur jusqu'à la commande.</li>
  </ul>

  <h2>Protections en place</h2>
  <ul>
    <li>Le site en ligne est servi en HTTPS : les échanges sont chiffrés.</li>
    <li>Requêtes préparées contre l'injection SQL, et jeton anti-falsification sur les formulaires.</li>
    <li>Dans la base, chaque type de compte n'a que les droits dont il a besoin.</li>
    <li>Les produits des fournisseurs sont vérifiés par un administrateur avant leur mise en ligne.</li>
  </ul>

  <h2>Limite à connaître</h2>
  <p>C'est un site d'école : il n'y a pas encore de « mot de passe oublié ».</p>
</div>
