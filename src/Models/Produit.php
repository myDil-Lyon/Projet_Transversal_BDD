<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

final class Produit extends Entite
{
    private const COLONNES_ADMIN = 'p.id_produit, p.nom, p.description, p.prix, p.stock, p.image_url, p.actif,
        p.date_ajout, c.id_categorie, c.nom AS categorie';

    public function id(): int { return (int) $this->ligne['id_produit']; }
    public function nom(): string { return (string) $this->ligne['nom']; }
    public function description(): ?string { return $this->ligne['description'] ?? null; }
    public function prix(): float { return (float) $this->ligne['prix']; }
    public function stock(): int { return (int) $this->ligne['stock']; }
    public function imageUrl(): ?string { return $this->ligne['image_url'] ?? null; }
    public function idCategorie(): int { return (int) $this->ligne['id_categorie']; }
    public function categorie(): string { return (string) $this->ligne['categorie']; }
    public function actif(): bool { return (bool) ($this->ligne['actif'] ?? true); }
    public function noteMoyenne(): ?float { return isset($this->ligne['note_moyenne']) ? (float) $this->ligne['note_moyenne'] : null; }
    public function nbAvis(): int { return (int) ($this->ligne['nb_avis'] ?? 0); }
    public function enStock(): bool { return $this->stock() > 0; }

    /** Produit en vente (vue v_catalogue), avec sa note moyenne. */
    public static function trouver(int $id): ?self
    {
        return self::depuisLigne(Database::ligne('SELECT * FROM v_catalogue WHERE id_produit = ?', [$id]));
    }

    /**
     * @param list<int> $ids
     * @return array<int, self> produits en vente, indexés par identifiant
     */
    public static function trouverPlusieurs(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $marqueurs = implode(',', array_fill(0, count($ids), '?'));
        $produits = [];
        foreach (Database::lignes("SELECT * FROM v_catalogue WHERE id_produit IN ({$marqueurs})", $ids) as $l) {
            $produits[(int) $l['id_produit']] = new self($l);
        }
        return $produits;
    }

    /** @return list<self> */
    public static function rechercherProduits(string $terme): array
    {
        return self::depuisLignes(Database::appeler('rechercherProduits', [$terme]));
    }

    /** @return list<Avis> */
    public function avisProduit(): array
    {
        return Avis::pourProduit($this->id());
    }

    // ------------------------------------------------------------ administration

    /** Tous les produits, y compris ceux retirés de la vente. */
    public static function trouverAdmin(int $id): ?self
    {
        return self::depuisLigne(Database::ligne(
            'SELECT ' . self::COLONNES_ADMIN . ' FROM produits p JOIN categories c ON c.id_categorie = p.id_categorie
              WHERE p.id_produit = ?', [$id], Database::ADMIN));
    }

    /** @return list<self> */
    public static function tousAdmin(string $recherche = '', ?int $idCategorie = null): array
    {
        $sql = 'SELECT ' . self::COLONNES_ADMIN . ' FROM produits p JOIN categories c ON c.id_categorie = p.id_categorie WHERE 1 = 1';
        $params = [];
        if ($recherche !== '') {
            $sql .= ' AND p.nom LIKE ?';
            $params[] = '%' . addcslashes($recherche, '%_\\') . '%';
        }
        if ($idCategorie) {
            $sql .= ' AND p.id_categorie = ?';
            $params[] = $idCategorie;
        }
        return self::depuisLignes(Database::lignes($sql . ' ORDER BY c.nom, p.nom', $params, Database::ADMIN));
    }

    public static function ajouterProduit(int $idCategorie, string $nom, string $description, float $prix, int $stock, string $imageUrl): int
    {
        return (int) Database::appelerAvecSortie('ajouterProduit',
            [$idCategorie, $nom, $description ?: null, $prix, $stock, $imageUrl ?: null], Database::ADMIN);
    }

    public function modifierPrix(float $nouveauPrix): void
    {
        Database::appeler('modifierPrix', [$this->id(), $nouveauPrix], Database::ADMIN);
    }

    public function reapprovisionnerProduit(int $quantite, string $motif): void
    {
        Database::appeler('reapprovisionnerProduit', [$this->id(), $quantite, $motif ?: null], Database::ADMIN);
    }

    /** Retrait de la vente ou remise en vente : un produit vendu ne se supprime pas (RG7). */
    public function definirActif(bool $actif): void
    {
        Database::modifier('UPDATE produits SET actif = ? WHERE id_produit = ?', [(int) $actif, $this->id()]);
    }

    public function modifierFiche(int $idCategorie, string $nom, string $description, string $imageUrl): void
    {
        if ($nom === '') {
            throw new ErreurMetier('Le nom du produit est obligatoire');
        }
        Database::modifier('UPDATE produits SET id_categorie = ?, nom = ?, description = ?, image_url = ? WHERE id_produit = ?',
            [$idCategorie, $nom, $description ?: null, $imageUrl ?: null, $this->id()]);
    }

    /** @return list<HistoriqueProduit> */
    public function historique(): array
    {
        return HistoriqueProduit::pourProduit($this->id());
    }

    /** @return list<array<string, mixed>> procédure à curseur alerteStockFaible */
    public static function alerteStockFaible(int $seuil): array
    {
        return Database::appeler('alerteStockFaible', [$seuil], Database::ADMIN);
    }
}
