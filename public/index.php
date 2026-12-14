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

// Espace client : suivi des commandes
$r->get('/mon-compte',                          [CompteController::class, 'commandes']);
$r->get('/mon-compte/commandes/{id}',           [CompteController::class, 'commande']);
$r->post('/mon-compte/commandes/{id}/annuler',  [CompteController::class, 'annulerCommande']);

// Administration : commandes et produits
$r->get('/admin',                               [Admin\CommandeController::class, 'index']);
$r->get('/admin/commandes',                     [Admin\CommandeController::class, 'index']);
$r->get('/admin/commandes/export',              [Admin\CommandeController::class, 'export']);
$r->get('/admin/commandes/{id}',                [Admin\CommandeController::class, 'fiche']);
$r->post('/admin/commandes/{id}/expedier',      [Admin\CommandeController::class, 'expedier']);
$r->post('/admin/commandes/{id}/livrer',        [Admin\CommandeController::class, 'livrer']);
$r->get('/admin/produits',                      [Admin\ProduitController::class, 'index']);
$r->get('/admin/produits/nouveau',              [Admin\ProduitController::class, 'nouveau']);
$r->post('/admin/produits',                     [Admin\ProduitController::class, 'creer']);
$r->get('/admin/produits/{id}',                 [Admin\ProduitController::class, 'fiche']);
$r->post('/admin/produits/{id}',                [Admin\ProduitController::class, 'modifier']);
$r->post('/admin/produits/{id}/activation',     [Admin\ProduitController::class, 'activation']);

$r->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
