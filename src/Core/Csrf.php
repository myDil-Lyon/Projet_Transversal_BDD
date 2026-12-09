<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Protection CSRF : chaque formulaire POST contient un jeton secret lié à la
 * session. Un site tiers ne peut pas le connaître, donc ne peut pas faire
 * agir l'utilisateur à son insu (passer une commande, changer un prix…).
 */
final class Csrf
{
    public static function jeton(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function champ(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::jeton() . '">';
    }

    public static function valide(?string $jeton): bool
    {
        return is_string($jeton) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $jeton);
    }
}
