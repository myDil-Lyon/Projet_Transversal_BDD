<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre ?? 'Boutique') ?> · Boutique</title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <header class="entete">
    <a class="logo" href="/">Boutique</a>
    <nav>
      <a href="/">Catalogue</a>
      <a href="/panier">Panier</a>
      <a href="/connexion">Connexion</a>
    </nav>
  </header>

  <main class="contenu">
    <?= $contenu ?>
  </main>

  <footer class="pied">Projet transversal · Système de gestion des commandes en ligne</footer>
  <script src="/js/app.js" defer></script>
</body>
</html>
