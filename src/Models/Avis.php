<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Classe d'association entre Utilisateur et Produit (table avis). */
final class Avis extends Entite
{
    public function auteur(): string { return (string) $this->ligne['auteur']; }
    public function note(): int { return (int) $this->ligne['note']; }
    public function commentaire(): ?string { return $this->ligne['commentaire'] ?? null; }
    public function dateAvis(): \DateTimeImmutable { return $this->date('date_avis'); }
    public function idUtilisateur(): ?int { return isset($this->ligne['id_utilisateur']) ? (int) $this->ligne['id_utilisateur'] : null; }
    public function idProduit(): ?int { return isset($this->ligne['id_produit']) ? (int) $this->ligne['id_produit'] : null; }
    public function produit(): ?string { return $this->ligne['produit'] ?? null; }
    public function produitEnVente(): bool { return (bool) ($this->ligne['actif'] ?? true); }

    /** @return list<self> avis publics (auteur affiché « Alice M. ») */
    public static function pourProduit(int $idProduit): array
    {
        return self::depuisLignes(Database::appeler('avisProduit', [$idProduit]));
    }

    /** @return list<self> tous les avis, pour la modération */
    public static function tous(): array
    {
        return self::depuisLignes(Database::lignes(
            "SELECT a.id_utilisateur, a.id_produit, p.nom AS produit, p.actif, CONCAT(u.prenom, ' ', u.nom) AS auteur,
                    a.note, a.commentaire, a.date_avis
               FROM avis a
               JOIN v_utilisateurs u ON u.id_utilisateur = a.id_utilisateur
               JOIN produits p       ON p.id_produit     = a.id_produit
              ORDER BY a.date_avis DESC", [], Database::ADMIN));
    }

    public static function supprimer(int $idUtilisateur, int $idProduit): void
    {
        Database::modifier('DELETE FROM avis WHERE id_utilisateur = ? AND id_produit = ?', [$idUtilisateur, $idProduit]);
    }
}
