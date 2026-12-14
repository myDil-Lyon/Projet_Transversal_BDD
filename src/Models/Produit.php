<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

final class Produit extends Entite
{
    private const COLONNES_ADMIN = 'p.id_produit, p.nom, p.description, p.prix, p.stock, p.image_url, p.actif,
        p.id_fournisseur, p.validation, p.motif_refus, c.id_categorie, c.nom AS categorie';

    private const SOURCE_ADMIN = 'FROM produits p JOIN categories c ON c.id_categorie = p.id_categorie
        LEFT JOIN v_fournisseurs f ON f.id_utilisateur = p.id_fournisseur';

    public function id(): int { return (int) $this->ligne['id_produit']; }
    public function nom(): string { return (string) $this->ligne['nom']; }
    public function description(): ?string { return $this->ligne['description'] ?? null; }
    public function prix(): float { return (float) $this->ligne['prix']; }
    public function stock(): int { return (int) $this->ligne['stock']; }
    public function imageUrl(): ?string { return $this->ligne['image_url'] ?? null; }
    public function idCategorie(): int { return (int) $this->ligne['id_categorie']; }
    public function categorie(): string { return (string) $this->ligne['categorie']; }
    public function actif(): bool { return (bool) ($this->ligne['actif'] ?? true); }
    public function enStock(): bool { return $this->stock() > 0; }
    public function boutique(): ?string { return $this->ligne['boutique'] ?? null; }
    public function validation(): string { return (string) ($this->ligne['validation'] ?? 'valide'); }
    public function motifRefus(): ?string { return $this->ligne['motif_refus'] ?? null; }

    /** Ce que voit le vendeur : en vente, retiré, en attente ou refusé. */
    public function etat(): string
    {
        return match ($this->validation()) {
            'en_attente' => 'En attente de validation',
            'refuse'     => 'Refusé',
            default      => $this->actif() ? 'En vente' : 'Retiré',
        };
    }

    /** Produit en vente (vue v_catalogue). */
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

    /** @return array<int, int> un produit en vente par catégorie, pour illustrer l'accueil */
    public static function vitrines(): array
    {
        $vitrines = [];
        foreach (Database::lignes('SELECT id_categorie, MIN(id_produit) AS id_produit FROM v_catalogue GROUP BY id_categorie') as $l) {
            $vitrines[(int) $l['id_categorie']] = (int) $l['id_produit'];
        }
        return $vitrines;
    }

    // ------------------------------------------------------------ administration

    /** Tous les produits, y compris ceux retirés de la vente. */
    public static function trouverAdmin(int $id): ?self
    {
        return self::depuisLigne(Database::ligne(
            'SELECT ' . self::COLONNES_ADMIN . ', f.nom_boutique AS boutique ' . self::SOURCE_ADMIN
              . ' WHERE p.id_produit = ?', [$id], Database::ADMIN));
    }

    /** @return list<self> les produits à valider d'abord */
    public static function tousAdmin(): array
    {
        return self::depuisLignes(Database::lignes(
            'SELECT ' . self::COLONNES_ADMIN . ', f.nom_boutique AS boutique ' . self::SOURCE_ADMIN
              . " ORDER BY p.validation <> 'en_attente', c.nom, p.nom", [], Database::ADMIN));
    }

    /** Décision de l'administrateur sur un produit de fournisseur. */
    public function valider(bool $accepte, string $motif): void
    {
        if (mb_strlen($motif) > 255) {
            throw new ErreurMetier('Le motif est trop long (255 caractères au plus)');
        }
        Database::appeler('validerProduit', [$this->id(), (int) $accepte, $motif ?: null], Database::ADMIN);
    }

    // ------------------------------------------------------------ espace fournisseur

    /** @return list<self> */
    public static function deFournisseur(int $idFournisseur): array
    {
        return self::depuisLignes(Database::appeler('produitsFournisseur', [$idFournisseur], Database::FOURNISSEUR));
    }

    public static function ajouterPourFournisseur(int $idFournisseur, int $idCategorie, string $nom,
        string $description, float $prix, int $stock, string $imageUrl): void
    {
        self::validerFiche($nom, $imageUrl);
        Database::appelerAvecSortie('ajouterProduitFournisseur',
            [$idFournisseur, $idCategorie, $nom, $description ?: null, $prix, $stock, $imageUrl ?: null],
            Database::FOURNISSEUR);
    }

    public static function modifierPourFournisseur(int $idFournisseur, int $idProduit, int $idCategorie,
        string $nom, string $description, float $prix, int $stock, string $imageUrl): void
    {
        self::validerFiche($nom, $imageUrl);
        Database::appeler('modifierProduitFournisseur',
            [$idFournisseur, $idProduit, $idCategorie, $nom, $description ?: null, $prix, $stock, $imageUrl ?: null],
            Database::FOURNISSEUR);
    }

    private static function validerFiche(string $nom, string $imageUrl): void
    {
        if (mb_strlen($nom) > 150 || mb_strlen($imageUrl) > 255) {
            throw new ErreurMetier('Le nom (150 caractères) ou l\'adresse de l\'image (255) est trop long');
        }
        if ($imageUrl !== '' && !preg_match('#^(/(?!/)|https://)#', $imageUrl)) {
            throw new ErreurMetier('L\'image doit commencer par / ou https://');
        }
    }

    public static function ajouterProduit(int $idCategorie, string $nom, string $description, float $prix, int $stock, string $imageUrl): int
    {
        return (int) Database::appelerAvecSortie('ajouterProduit',
            [$idCategorie, $nom, $description ?: null, $prix, $stock, $imageUrl ?: null], Database::ADMIN);
    }

    /** Fiche, prix et stock. Les commandes déjà passées gardent leur prix (details_commandes). */
    public function modifier(int $idCategorie, string $nom, string $description, string $imageUrl, float $prix, int $stock): void
    {
        if ($nom === '' || mb_strlen($nom) > 150) {
            throw new ErreurMetier('Le nom du produit est obligatoire (150 caractères au plus)');
        }
        if ($prix < 0 || $prix > 99999999 || $stock < 0) {
            throw new ErreurMetier('Le prix et le stock doivent être positifs');
        }
        Database::modifier('UPDATE produits SET id_categorie = ?, nom = ?, description = ?, image_url = ?, prix = ?, stock = ?
                             WHERE id_produit = ?',
            [$idCategorie, $nom, $description ?: null, $imageUrl ?: null, $prix, $stock, $this->id()]);
    }

    /** Retrait de la vente ou remise en vente : un produit vendu ne se supprime pas. */
    public function definirActif(bool $actif): void
    {
        Database::modifier('UPDATE produits SET actif = ? WHERE id_produit = ?', [(int) $actif, $this->id()]);
    }

    /** @return list<array<string, mixed>> procédure à curseur alerteStockFaible */
    public static function alerteStockFaible(int $seuil): array
    {
        return Database::appeler('alerteStockFaible', [$seuil], Database::ADMIN);
    }
}
