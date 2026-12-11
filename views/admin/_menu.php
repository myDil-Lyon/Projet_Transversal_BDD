<nav class="sous-menu" aria-label="Administration">
  <a href="/admin"<?= page_active('/admin', true) ?>>Tableau de bord</a>
  <a href="/admin/commandes"<?= page_active('/admin/commandes') ?>>Commandes</a>
  <a href="/admin/produits"<?= page_active('/admin/produits') ?>>Produits</a>
  <a href="/admin/categories"<?= page_active('/admin/categories') ?>>Catégories</a>
  <a href="/admin/utilisateurs"<?= page_active('/admin/utilisateurs') ?>>Comptes</a>
  <a href="/admin/avis"<?= page_active('/admin/avis') ?>>Avis</a>
  <a href="/admin/paiements"<?= page_active('/admin/paiements') ?>>Paiements</a>
  <a href="/admin/rapports"<?= page_active('/admin/rapports') ?>>Rapports</a>
</nav>
