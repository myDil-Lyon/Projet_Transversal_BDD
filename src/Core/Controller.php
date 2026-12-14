<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Classe mère des contrôleurs : affichage, redirections, contrôle d'accès,
 * vérification CSRF et lecture des champs de formulaire.
 */
abstract class Controller
{
    protected function afficher(string $vue, array $donnees = [], int $code = 200): void
    {
        http_response_code($code);
        View::afficher($vue, $donnees);
    }

    protected function rediriger(string $url): never
    {
        // uniquement des chemins internes : pas de redirection ouverte vers un autre site
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
            $url = '/';
        }
        header('Location: ' . $url, true, 303);
        exit;
    }

    protected function introuvable(string $titre = 'Page introuvable'): void
    {
        $this->afficher('erreurs/404', ['titre' => $titre], 404);
    }

    /** Page réservée aux utilisateurs connectés : sinon, connexion puis retour ici. */
    protected function exigerConnexion(): int
    {
        if (!Auth::estConnecte()) {
            Session::set('apres_connexion', $_SERVER['REQUEST_URI'] ?? '/');
            Session::flash('info', 'Connectez-vous pour continuer.');
            $this->rediriger('/connexion');
        }
        return (int) Auth::id();
    }

    protected function exigerAdmin(): int
    {
        $id = $this->exigerConnexion();
        if (!Auth::estAdmin()) {
            $this->afficher('erreurs/403', ['titre' => 'Accès refusé'], 403);
            exit;
        }
        return $id;
    }

    protected function exigerFournisseur(): int
    {
        $id = $this->exigerConnexion();
        if (!Auth::estFournisseur()) {
            $this->afficher('erreurs/403', ['titre' => 'Accès refusé'], 403);
            exit;
        }
        return $id;
    }

    /** Tout formulaire POST doit porter le jeton CSRF de la session. */
    protected function verifierCsrf(): void
    {
        if (!Csrf::valide($_POST['_csrf'] ?? null)) {
            Session::flash('erreur', 'Votre session a expiré. Merci de recommencer.');
            $this->rediriger($this->pagePrecedente());
        }
    }

    protected function texte(string $champ): string
    {
        $valeur = $_POST[$champ] ?? '';
        return is_string($valeur) ? trim($valeur) : '';
    }

    protected function entier(string $champ, ?int $defaut = null): ?int
    {
        $valeur = filter_var($_POST[$champ] ?? null, FILTER_VALIDATE_INT);
        return $valeur === false ? $defaut : $valeur;
    }

    protected function decimal(string $champ): ?float
    {
        $brut = str_replace([' ', ','], ['', '.'], (string) ($_POST[$champ] ?? ''));
        $valeur = filter_var($brut, FILTER_VALIDATE_FLOAT);
        return $valeur === false ? null : $valeur;
    }

    protected function parametre(string $nom): string
    {
        $valeur = $_GET[$nom] ?? '';
        return is_string($valeur) ? trim($valeur) : '';
    }

    /**
     * Exécute une action métier : en cas d'ErreurMetier (règle refusée par la
     * base ou par la validation), le message est affiché et on revient au formulaire.
     */
    protected function tenter(callable $action, string $succes, string $redirectionSucces, ?string $redirectionErreur = null): never
    {
        try {
            $action();
            Session::flash('succes', $succes);
            $this->rediriger($redirectionSucces);
        } catch (ErreurMetier $e) {
            Session::memoriserSaisie($_POST);
            Session::flash('erreur', $e->getMessage());
            $this->rediriger($redirectionErreur ?? $this->pagePrecedente($redirectionSucces));
        }
    }

    /** Page d'où vient le formulaire (même site uniquement), sinon $defaut. */
    protected function pagePrecedente(string $defaut = '/'): string
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $morceaux = parse_url($referer);
        if (!$morceaux || empty($morceaux['path'])) {
            return $defaut;
        }
        $hote = isset($morceaux['host']) ? $morceaux['host'] . (isset($morceaux['port']) ? ':' . $morceaux['port'] : '') : null;
        if ($hote !== null && $hote !== ($_SERVER['HTTP_HOST'] ?? '')) {
            return $defaut;
        }
        return $morceaux['path'] . (isset($morceaux['query']) ? '?' . $morceaux['query'] : '');
    }
}
