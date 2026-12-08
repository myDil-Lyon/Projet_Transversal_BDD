<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function afficher(string $vue, array $donnees = []): void
    {
        extract($donnees, EXTR_SKIP);
        $racine = dirname(__DIR__, 2) . '/views/';
        ob_start();
        require $racine . $vue . '.php';
        $contenu = ob_get_clean();
        require $racine . 'layout.php';
    }
}
