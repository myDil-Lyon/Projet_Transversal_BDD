<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Catalogue
{
    /** Catégories avec leur nombre de produits (vue v_categories). */
    public static function categories(): array
    {
        return Database::connexion()
            ->query('SELECT id_categorie, nom, description, nb_produits FROM v_categories ORDER BY nom')
            ->fetchAll();
    }

    public static function categorie(int $id): ?array
    {
        $stmt = Database::connexion()->prepare('SELECT id_categorie, nom, description FROM v_categories WHERE id_categorie = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Produits d'une catégorie, préparés par la procédure à curseur. */
    public static function produitsParCategorie(int $idCategorie): array
    {
        return Database::appeler('afficherProduitsCategorie', [$idCategorie]);
    }
}
