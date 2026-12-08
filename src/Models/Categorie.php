<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

final class Categorie extends Entite
{
    public function id(): int { return (int) $this->ligne['id_categorie']; }
    public function nom(): string { return (string) $this->ligne['nom']; }
    public function description(): ?string { return $this->ligne['description'] ?? null; }
    public function nbProduits(): int { return (int) ($this->ligne['nb_produits'] ?? 0); }

    /** @return list<self> catégories avec leur nombre de produits en vente (vue v_categories) */
    public static function toutes(): array
    {
        return self::depuisLignes(Database::lignes(
            'SELECT id_categorie, nom, description, nb_produits FROM v_categories ORDER BY nom'
        ));
    }

    public static function trouver(int $id): ?self
    {
        return self::depuisLigne(Database::ligne(
            'SELECT id_categorie, nom, description, nb_produits FROM v_categories WHERE id_categorie = ?', [$id]
        ));
    }

    /**
     * Produits en vente, préparés pour l'affichage par la procédure à curseur
     * afficherProduitsCategorie (rang, prix formaté, disponibilité).
     *
     * @return list<array<string, mixed>>
     */
    public function afficherProduitsCategorie(): array
    {
        return Database::appeler('afficherProduitsCategorie', [$this->id()]);
    }

    // ------------------------------------------------------------ administration

    public static function creer(string $nom, string $description): int
    {
        self::valider($nom);
        Database::modifier('INSERT INTO categories (nom, description) VALUES (?, ?)', [$nom, $description ?: null]);
        return Database::dernierId();
    }

    public function modifier(string $nom, string $description): void
    {
        self::valider($nom);
        Database::modifier('UPDATE categories SET nom = ?, description = ? WHERE id_categorie = ?',
            [$nom, $description ?: null, $this->id()]);
    }

    private static function valider(string $nom): void
    {
        if ($nom === '' || mb_strlen($nom) > 100) {
            throw new ErreurMetier('Le nom de la catégorie est obligatoire (100 caractères au plus).');
        }
    }
}
