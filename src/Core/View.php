<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Affiche une vue dans le gabarit général (views/layout.php). */
    public static function afficher(string $vue, array $donnees = [], string $gabarit = 'layout'): void
    {
        $racine = dirname(__DIR__, 2) . '/views/';
        $donnees += [
            'utilisateurConnecte' => Auth::utilisateur(),
            'messagesFlash'       => Session::lireFlash(),
            'saisie'              => Session::lireSaisie(),
        ];
        extract($donnees, EXTR_SKIP);
        ob_start();
        require $racine . $vue . '.php';
        $contenu = ob_get_clean();
        require $racine . $gabarit . '.php';
    }
}
