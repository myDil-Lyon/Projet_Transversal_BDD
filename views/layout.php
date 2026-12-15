<?php require_once __DIR__ . '/partials/icones.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Boutique en ligne : high-tech, maison, mode, sport, beauté et loisirs.">
  <title><?= e($titre ?? 'Boutique') ?> · Comptoir</title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="<?= asset('/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('/css/pages.css') ?>">
</head>
<body>
  <a class="lien-evitement" href="#contenu">Aller au contenu</a>

  <header class="entete">
    <div class="conteneur entete__barre">
      <a class="logo" href="/" aria-label="Comptoir, accueil"><img src="<?= asset('/img/logo.svg') ?>" alt="Comptoir" width="156" height="40"></a>

      <nav class="entete__nav" aria-label="Navigation principale">
        <a href="/">Catalogue</a>
        <?php if ($utilisateurConnecte): ?>
          <?php if (($utilisateurConnecte['role'] ?? '') === 'admin'): ?><a href="/admin/commandes">Administration</a><?php endif; ?>
          <?php if (($utilisateurConnecte['role'] ?? '') === 'fournisseur'): ?><a href="/fournisseur">Ma boutique</a><?php endif; ?>
          <a href="/mon-compte">Mes commandes</a>
          <a href="/mon-compte/parametres">Paramètres</a>
          <form method="post" action="/deconnexion" class="entete__deconnexion">
            <?= champ_csrf() ?>
            <button class="lien-bouton" type="submit">Déconnexion</button>
          </form>
        <?php else: ?>
          <a href="/connexion">Connexion</a>
        <?php endif; ?>
        <button class="lien-panier" type="button" data-ouvrir-panier
                aria-label="Ouvrir le panier" aria-controls="panier" aria-expanded="false">
          <?= icone('panier') ?> Panier <span class="compteur" data-compteur-panier hidden>0</span>
        </button>
      </nav>
    </div>
  </header>

  <main id="contenu" class="conteneur contenu">
    <?php require __DIR__ . '/partials/flash.php'; ?>
    <?= $contenu ?>
  </main>

  <footer class="pied">
    <div class="conteneur pied__colonnes">
      <div>
        <p class="pied__marque"><img src="<?= asset('/img/logo.svg') ?>" alt="Comptoir" width="117" height="30"></p>
        <p>Système de gestion des commandes en ligne.</p>
      </div>
      <nav aria-labelledby="pied-boutique">
        <h2 id="pied-boutique">Boutique</h2>
        <ul>
          <li><a href="/">Catalogue</a></li>
        </ul>
      </nav>
      <nav aria-labelledby="pied-compte">
        <h2 id="pied-compte">Mon compte</h2>
        <ul>
          <?php if ($utilisateurConnecte): ?>
            <li><a href="/mon-compte">Mes commandes</a></li>
            <li><a href="/mon-compte/parametres">Paramètres</a></li>
          <?php else: ?>
            <li><a href="/connexion">Connexion</a></li>
            <li><a href="/inscription">Créer un compte</a></li>
          <?php endif; ?>
        </ul>
      </nav>
      <nav aria-labelledby="pied-infos">
        <h2 id="pied-infos">Informations</h2>
        <ul>
          <li><a href="/securite">Sécurité et données</a></li>
          <?php if (!in_array($utilisateurConnecte['role'] ?? '', ['admin', 'fournisseur'], true)): ?><li><a href="/devenir-fournisseur">Devenir fournisseur</a></li><?php endif; ?>
          <li><a href="/credits-photos">Crédits photos</a></li>
        </ul>
      </nav>
    </div>
    <p class="conteneur pied__mention">Projet transversal EPSI</p>
  </footer>

  <!-- Panier : panneau latéral, rempli par /js/app.js -->
  <div class="voile" data-voile hidden></div>
  <aside id="panier" class="tiroir" aria-label="Panier" aria-hidden="true" tabindex="-1">
    <div class="tiroir__entete">
      <h2>Panier</h2>
      <button class="bouton-fermer" type="button" data-fermer-panier aria-label="Fermer le panier">×</button>
    </div>
    <div class="tiroir__corps" data-lignes-panier></div>
    <div class="tiroir__pied" data-pied-panier>
      <div class="tiroir__total"><span>Total</span><strong data-total-panier>0,00 €</strong></div>
      <form method="post" action="/commande" data-form-commande>
        <?= champ_csrf() ?>
        <input type="hidden" name="panier" data-champ-panier>
        <button class="bouton" type="submit">Passer la commande</button>
      </form>
    </div>
  </aside>

  <div class="notification" role="status" aria-live="polite" data-notification></div>

  <script src="<?= asset('/js/app.js') ?>" defer></script>
</body>
</html>
