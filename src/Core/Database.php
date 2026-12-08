<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Deux connexions distinctes, une par rôle MySQL :
 *   - 'client' : compte app_client (vues du catalogue + procédures autorisées)
 *   - 'admin'  : compte app_admin  (back-office)
 * Le principe du moindre privilège est donc appliqué jusque dans MySQL.
 */
final class Database
{
    /** @var array<string, PDO> */
    private static array $connexions = [];

    public static function connexion(string $role = 'client'): PDO
    {
        if (!isset(self::$connexions[$role])) {
            $prefixe = $role === 'admin' ? 'DB_ADMIN' : 'DB_CLIENT';
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                Config::get('DB_HOST', 'localhost'),
                Config::get('DB_PORT', '3306'),
                Config::get('DB_NAME', 'ecommerce')
            );
            self::$connexions[$role] = new PDO($dsn, Config::get("{$prefixe}_USER"), Config::get("{$prefixe}_PASSWORD"), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // vraies requêtes préparées côté MySQL
            ]);
        }
        return self::$connexions[$role];
    }

    /**
     * Appelle une procédure stockée avec des paramètres liés (anti-injection)
     * et renvoie le premier jeu de résultats.
     */
    public static function appeler(string $procedure, array $params = [], string $role = 'client'): array
    {
        if (!preg_match('/^[A-Za-z_]+$/', $procedure)) {
            throw new \InvalidArgumentException('Nom de procédure invalide');
        }
        $marqueurs = implode(', ', array_fill(0, count($params), '?'));
        $stmt = self::connexion($role)->prepare("CALL {$procedure}({$marqueurs})");
        $stmt->execute(array_values($params));
        $lignes = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
        $stmt->closeCursor();   // libère les jeux de résultats suivants du CALL
        return $lignes;
    }
}
