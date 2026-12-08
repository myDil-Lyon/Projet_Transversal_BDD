<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lit la configuration depuis les variables d'environnement
 * (fournies par Docker) ou, à défaut, depuis le fichier .env.
 */
final class Config
{
    private static array $valeurs = [];

    public static function charger(string $fichierEnv): void
    {
        if (!is_file($fichierEnv)) {
            return;
        }
        foreach (file($fichierEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
                continue;
            }
            [$cle, $valeur] = array_map('trim', explode('=', $ligne, 2));
            self::$valeurs[$cle] = trim($valeur, "\"'");
        }
    }

    public static function get(string $cle, ?string $defaut = null): ?string
    {
        $env = getenv($cle);
        return $env !== false ? $env : (self::$valeurs[$cle] ?? $defaut);
    }
}
