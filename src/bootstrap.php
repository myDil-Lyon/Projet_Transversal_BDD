<?php
declare(strict_types=1);

// Autoloader PSR-4 : App\Core\Router => src/Core/Router.php
spl_autoload_register(function (string $classe): void {
    $prefixe = 'App\\';
    if (!str_starts_with($classe, $prefixe)) {
        return;
    }
    $fichier = __DIR__ . '/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});

/** Échappement HTML (protection XSS) : à utiliser pour TOUTE donnée affichée. */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

App\Core\Config::charger(dirname(__DIR__) . '/.env');

// Session sécurisée
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
session_start();

if (App\Core\Config::get('APP_ENV') !== 'dev') {
    ini_set('display_errors', '0');
}
