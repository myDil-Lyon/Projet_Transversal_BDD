<?php
declare(strict_types=1);

// Point d'entrée unique (front controller) : toutes les URL arrivent ici.
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\CatalogueController;
use App\Controllers\CommandeController;
use App\Controllers\CompteController;
use App\Controllers\FournisseurController;
use App\Core\Router;

$r = new Router();

// Catalogue (visiteur)
$r->get('/',                      [CatalogueController::class, 'accueil']);
$r->get('/categorie/{id}',        [CatalogueController::class, 'categorie']);
$r->get('/produit/{id}',          [CatalogueController::class, 'produit']);
$r->get('/credits-photos',        [CatalogueController::class, 'creditsPhotos']);

$r->get('/securite',              [CatalogueController::class, 'securite']);

// Fournisseurs : inscription, invitation, puis leurs produits
$r->get('/devenir-fournisseur',   [FournisseurController::class, 'devenir']);
$r->post('/devenir-fournisseur',  [FournisseurController::class, 'inscrire']);
$r->get('/invitation',            [FournisseurController::class, 'invitation']);
$r->post('/invitation',           [FournisseurController::class, 'activer']);
$r->get('/fournisseur',                   [FournisseurController::class, 'produits']);
$r->get('/fournisseur/dossier',            [FournisseurController::class, 'dossier']);
$r->post('/fournisseur/dossier',           [FournisseurController::class, 'deposerPieces']);
$r->get('/fournisseur/produits/nouveau',  [FournisseurController::class, 'nouveau']);
$r->post('/fournisseur/produits',         [FournisseurController::class, 'creer']);
$r->get('/fournisseur/produits/{id}',     [FournisseurController::class, 'fiche']);
$r->post('/fournisseur/produits/{id}',    [FournisseurController::class, 'modifier']);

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
$r->get('/mon-compte/parametres',               [CompteController::class, 'parametres']);
$r->post('/mon-compte/parametres/profil',       [CompteController::class, 'modifierProfil']);
$r->post('/mon-compte/parametres/mot-de-passe', [CompteController::class, 'modifierMotDePasse']);
$r->post('/mon-compte/parametres/boutique',     [CompteController::class, 'renommerBoutique']);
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

$r->post('/admin/produits/{id}/validation',     [Admin\ProduitController::class, 'validation']);
$r->get('/admin/fournisseurs',                  [Admin\FournisseurController::class, 'index']);
$r->post('/admin/fournisseurs',                 [Admin\FournisseurController::class, 'inviter']);
$r->post('/admin/fournisseurs/{id}/decision',   [Admin\FournisseurController::class, 'decider']);
$r->post('/admin/fournisseurs/{id}/relance',    [Admin\FournisseurController::class, 'relancer']);
$r->get('/admin/justificatifs/{id}',            [Admin\JustificatifController::class, 'afficherPiece']);
$r->get('/admin/journal',                       [Admin\JournalController::class, 'index']);

$r->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
