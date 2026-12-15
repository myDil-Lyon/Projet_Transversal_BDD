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

require __DIR__ . '/helpers.php';

App\Core\Config::charger(dirname(__DIR__) . '/.env');
$enDev = App\Core\Config::get('APP_ENV') === 'dev';
ini_set('display_errors', $enDev ? '1' : '0');

// En production, le relais HTTPS (Caddy) transmet en HTTP au conteneur PHP,
// qui n'est joignable que par lui : on reprend le protocole vu par le visiteur.
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';   // le cookie de session devient « secure »
}

// Les scripts en ligne de commande (relances) n'ont ni session ni page d'erreur
if (PHP_SAPI !== 'cli') {
    App\Core\Session::demarrer();
}

// Erreurs non rattrapées : page propre pour l'utilisateur, détail en dev seulement
set_exception_handler(function (Throwable $e) use ($enDev): void {
    error_log((string) $e);
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    $metier = $e instanceof App\Core\ErreurMetier;
    http_response_code($metier ? 400 : 500);
    App\Core\View::afficher('erreurs/500', [
        'titre'   => $metier ? 'Action impossible' : 'Erreur interne',
        'message' => $metier ? $e->getMessage() : ($enDev ? get_class($e) . ' : ' . $e->getMessage() : null),
    ]);
});
