<?php
declare(strict_types=1);

namespace App\Core;

/** Session PHP sécurisée et messages « flash » (affichés une seule fois). */
final class Session
{
    public static function demarrer(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    /** Nouvel identifiant de session : à faire à la connexion (anti fixation de session). */
    public static function regenerer(): void
    {
        session_regenerate_id(true);
    }

    public static function detruire(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function get(string $cle, mixed $defaut = null): mixed
    {
        return $_SESSION[$cle] ?? $defaut;
    }

    public static function set(string $cle, mixed $valeur): void
    {
        $_SESSION[$cle] = $valeur;
    }

    public static function retirer(string $cle): void
    {
        unset($_SESSION[$cle]);
    }

    /** @param 'succes'|'erreur'|'info' $type */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type: string, message: string}> */
    public static function lireFlash(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }

    /** Valeurs saisies, renvoyées au formulaire après une erreur. */
    public static function memoriserSaisie(array $donnees): void
    {
        unset($donnees['mot_de_passe'], $donnees['mot_de_passe_confirmation'], $donnees['ancien_mot_de_passe'], $donnees['_csrf']);
        $_SESSION['saisie'] = $donnees;
    }

    public static function lireSaisie(): array
    {
        $saisie = $_SESSION['saisie'] ?? [];
        unset($_SESSION['saisie']);
        return $saisie;
    }
}
