<?php
declare(strict_types=1);

// Point d'entrée unique (front controller) : toutes les URL arrivent ici.
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\CatalogueController;
use App\Core\Router;

$router = new Router();

$router->get('/',                [CatalogueController::class, 'accueil']);
$router->get('/categorie/{id}',  [CatalogueController::class, 'categorie']);

// À venir : /connexion, /inscription, /panier, /commande, /mon-compte, /admin/...

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
