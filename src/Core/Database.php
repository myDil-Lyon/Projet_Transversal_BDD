<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Accès à MySQL. Trois connexions distinctes, une par rôle MySQL :
 *   - 'client' : compte app_client (vues du catalogue + procédures autorisées)
 *   - 'admin'  : compte app_admin  (back-office)
 *   - 'fournisseur' : compte app_fournisseur (ses produits, par procédures)
 *   - 'notifications' : compte app_notifications (script d'envoi des relances, jamais le site web)
 * Le principe du moindre privilège est donc appliqué jusque dans MySQL.
 *
 * Toutes les requêtes sont préparées : aucune valeur n'est concaténée.
 * Une erreur SIGNAL 45000 de la base devient une ErreurMetier.
 */
final class Database
{
    public const CLIENT = 'client';
    public const ADMIN  = 'admin';
    public const FOURNISSEUR = 'fournisseur';
    public const NOTIFICATIONS = 'notifications';

    /** @var array<string, PDO> */
    private static array $connexions = [];

    public static function connexion(string $role = self::CLIENT): PDO
    {
        if (!isset(self::$connexions[$role])) {
            $prefixe = 'DB_' . strtoupper($role);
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
     * Appelle une procédure stockée et renvoie son premier jeu de résultats.
     *
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    public static function appeler(string $procedure, array $params = [], string $role = self::CLIENT): array
    {
        $stmt = self::executer(self::sqlAppel($procedure, count($params)), $params, $role);
        $lignes = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
        $stmt->closeCursor();   // libère les jeux de résultats suivants du CALL
        return $lignes;
    }

    /**
     * Appelle une procédure qui a un paramètre OUT (toujours le dernier)
     * et renvoie sa valeur.
     *
     * @param list<mixed> $params paramètres IN
     */
    public static function appelerAvecSortie(string $procedure, array $params, string $role = self::CLIENT): mixed
    {
        $marqueurs = implode(', ', [...array_fill(0, count($params), '?'), '@sortie']);
        self::verifierNom($procedure);
        self::executer("CALL {$procedure}({$marqueurs})", $params, $role)->closeCursor();
        return self::connexion($role)->query('SELECT @sortie')->fetchColumn();
    }

    /**
     * Requête SELECT : toutes les lignes.
     *
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    public static function lignes(string $sql, array $params = [], string $role = self::CLIENT): array
    {
        return self::executer($sql, $params, $role)->fetchAll();
    }

    /** Requête SELECT : la première ligne, ou null. */
    public static function ligne(string $sql, array $params = [], string $role = self::CLIENT): ?array
    {
        return self::executer($sql, $params, $role)->fetch() ?: null;
    }

    /** INSERT, UPDATE ou DELETE : renvoie le nombre de lignes touchées. */
    public static function modifier(string $sql, array $params = [], string $role = self::ADMIN): int
    {
        return self::executer($sql, $params, $role)->rowCount();
    }

    public static function dernierId(string $role = self::ADMIN): int
    {
        return (int) self::connexion($role)->lastInsertId();
    }

    private static function executer(string $sql, array $params, string $role): PDOStatement
    {
        try {
            $stmt = self::connexion($role)->prepare($sql);
            $stmt->execute(array_values($params));
            return $stmt;
        } catch (PDOException $e) {
            throw self::traduire($e);
        }
    }

    /** Erreur métier de la base => message lisible ; le reste reste technique. */
    private static function traduire(PDOException $e): \Throwable
    {
        $etat = $e->errorInfo[0] ?? '';
        $message = $e->errorInfo[2] ?? '';
        if ($etat === '45000') {
            return new ErreurMetier($message, 0, $e);
        }
        if ($etat === '23000' && str_contains($message, 'Duplicate')) {
            return new ErreurMetier('Cet élément existe déjà.', 0, $e);
        }
        return $e;
    }

    private static function sqlAppel(string $procedure, int $nbParams): string
    {
        self::verifierNom($procedure);
        return "CALL {$procedure}(" . implode(', ', array_fill(0, $nbParams, '?')) . ')';
    }

    private static function verifierNom(string $procedure): void
    {
        if (!preg_match('/^[A-Za-z_]+$/', $procedure)) {
            throw new \InvalidArgumentException('Nom de procédure invalide');
        }
    }
}
