<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, array<string, callable|array>> */
    private array $routes = [];

    public function get(string $chemin, callable|array $action): void
    {
        $this->routes['GET'][$chemin] = $action;
    }

    public function post(string $chemin, callable|array $action): void
    {
        $this->routes['POST'][$chemin] = $action;
    }

    public function dispatch(string $methode, string $uri): void
    {
        $chemin = rtrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/') ?: '/';

        foreach ($this->routes[$methode] ?? [] as $motif => $action) {
            // /categorie/{id} => capture d'un identifiant numérique
            $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '(\d+)', $motif) . '$#';
            if (preg_match($regex, $chemin, $m)) {
                array_shift($m);
                if (is_array($action)) {
                    [$classe, $methodeCtrl] = $action;
                    $action = [new $classe(), $methodeCtrl];
                }
                $action(...array_map('intval', $m));
                return;
            }
        }

        http_response_code(404);
        View::afficher('erreurs/404', ['titre' => 'Page introuvable']);
    }
}
