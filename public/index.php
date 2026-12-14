<?php
declare(strict_types=1);

// Point d'entrée unique (front controller) : toutes les URL arrivent ici.
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\CatalogueController;
use App\Controllers\CommandeController;
use App\Controllers\CompteController;
use App\Core\Router;

$r = new Router();

// Catalogue (visiteur)
$r->get('/',                      [CatalogueController::class, 'accueil']);
$r->get('/categorie/{id}',        [CatalogueController::class, 'categorie']);
$r->get('/produit/{id}',          [CatalogueController::class, 'produit']);
$r->get('/recherche',             [CatalogueController::class, 'recherche']);
$r->get('/credits-photos',        [CatalogueController::class, 'creditsPhotos']);

// Compte : inscription, connexion, déconnexion
$r->get('/connexion',             [AuthController::class, 'connexion']);
$r->post('/connexion',            [AuthController::class, 'seConnecter']);
$r->get('/inscription',           [AuthController::class, 'inscription']);
$r->post('/inscription',          [AuthController::class, 'sInscrire']);
$r->post('/deconnexion',          [AuthController::class, 'deconnexion']);

// Tunnel de commande
$r->post('/commande',             [CommandeController::class, 'recevoirPanier']);
$r->get('/commande/validation',   [CommandeController::class, 'validation']);
$r->post('/commande/validation',  [CommandeController::class, 'passer']);
$r->get('/commande/{id}/paiement',  [CommandeController::class, 'paiement']);
$r->post('/commande/{id}/paiement', [CommandeController::class, 'payer']);

// Espace client
$r->get('/mon-compte',                          [CompteController::class, 'tableau']);
$r->get('/mon-compte/profil',                   [CompteController::class, 'versTableau']);
$r->post('/mon-compte/profil',                  [CompteController::class, 'modifierProfil']);
$r->get('/mon-compte/mot-de-passe',             [CompteController::class, 'versTableau']);
$r->post('/mon-compte/mot-de-passe',            [CompteController::class, 'changerMotDePasse']);
$r->get('/mon-compte/adresses',                 [CompteController::class, 'adresses']);
$r->post('/mon-compte/adresses',                [CompteController::class, 'ajouterAdresse']);
$r->post('/mon-compte/adresses/{id}/retirer',   [CompteController::class, 'retirerAdresse']);
$r->post('/mon-compte/adresses/{id}/defaut',    [CompteController::class, 'adresseParDefaut']);
$r->get('/mon-compte/commandes',                [CompteController::class, 'commandes']);
$r->get('/mon-compte/commandes/{id}',           [CompteController::class, 'commande']);
$r->post('/mon-compte/commandes/{id}/annuler',  [CompteController::class, 'annulerCommande']);
$r->post('/produit/{id}/avis',                  [CompteController::class, 'donnerAvis']);

// Administration
$r->get('/admin',                               [Admin\TableauDeBordController::class, 'index']);
$r->get('/admin/produits',                      [Admin\ProduitController::class, 'index']);
$r->get('/admin/produits/nouveau',              [Admin\ProduitController::class, 'nouveau']);
$r->post('/admin/produits',                     [Admin\ProduitController::class, 'creer']);
$r->get('/admin/produits/{id}',                 [Admin\ProduitController::class, 'fiche']);
$r->post('/admin/produits/{id}',                [Admin\ProduitController::class, 'modifier']);
$r->post('/admin/produits/{id}/prix',           [Admin\ProduitController::class, 'prix']);
$r->post('/admin/produits/{id}/stock',          [Admin\ProduitController::class, 'stock']);
$r->post('/admin/produits/{id}/activation',     [Admin\ProduitController::class, 'activation']);
$r->get('/admin/categories',                    [Admin\CategorieController::class, 'index']);
$r->post('/admin/categories',                   [Admin\CategorieController::class, 'creer']);
$r->post('/admin/categories/{id}',              [Admin\CategorieController::class, 'modifier']);
$r->get('/admin/commandes',                     [Admin\CommandeController::class, 'index']);
$r->get('/admin/commandes/export',              [Admin\CommandeController::class, 'export']);
$r->get('/admin/commandes/{id}',                [Admin\CommandeController::class, 'fiche']);
$r->post('/admin/commandes/{id}/expedier',      [Admin\CommandeController::class, 'expedier']);
$r->post('/admin/commandes/{id}/livrer',        [Admin\CommandeController::class, 'livrer']);
$r->post('/admin/commandes/{id}/annuler',       [Admin\CommandeController::class, 'annuler']);
$r->get('/admin/paiements',                     [Admin\CommandeController::class, 'paiements']);
$r->get('/admin/utilisateurs',                  [Admin\UtilisateurController::class, 'index']);
$r->post('/admin/utilisateurs/{id}/activation', [Admin\UtilisateurController::class, 'activation']);
$r->post('/admin/utilisateurs/{id}/role',       [Admin\UtilisateurController::class, 'role']);
$r->get('/admin/avis',                          [Admin\AvisController::class, 'index']);
$r->post('/admin/avis/{utilisateur}/{produit}/supprimer', [Admin\AvisController::class, 'supprimer']);
$r->get('/admin/rapports',                      [Admin\RapportController::class, 'index']);

App\Core\Auth::synchroniser();
$r->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
