<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Routeur : associe une méthode HTTP et un chemin à une action de contrôleur.
 * Les segments {xxx} capturent un identifiant numérique, passé en entier.
 */
final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [];

    public function get(string $chemin, array $action): void
    {
        $this->routes['GET'][$chemin] = $action;
    }

    public function post(string $chemin, array $action): void
    {
        $this->routes['POST'][$chemin] = $action;
    }

    public function dispatch(string $methode, string $uri): void
    {
        $chemin = rtrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/') ?: '/';

        foreach ($this->routes[$methode] ?? [] as $motif => [$classe, $methodeCtrl]) {
            $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '(\d{1,10})', $motif) . '$#';
            if (preg_match($regex, $chemin, $m)) {
                array_shift($m);
                (new $classe())->$methodeCtrl(...array_map('intval', $m));
                return;
            }
        }

        // le chemin existe, mais pas pour cette méthode HTTP
        foreach ($this->routes as $autreMethode => $routes) {
            foreach (array_keys($routes) as $motif) {
                $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '(\d{1,10})', $motif) . '$#';
                if ($autreMethode !== $methode && preg_match($regex, $chemin)) {
                    http_response_code(405);
                    header('Allow: ' . $autreMethode);
                    View::afficher('erreurs/405', ['titre' => 'Méthode non autorisée']);
                    return;
                }
            }
        }

        http_response_code(404);
        View::afficher('erreurs/404', ['titre' => 'Page introuvable']);
    }
}
