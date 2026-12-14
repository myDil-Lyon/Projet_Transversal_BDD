<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Paiement, toujours lu à travers la vue masquée v_paiements_securises. */
final class Paiement extends Entite
{
    public function id(): int { return (int) $this->ligne['id_paiement']; }
    public function idCommande(): int { return (int) $this->ligne['id_commande']; }
    public function montant(): float { return (float) $this->ligne['montant']; }
    public function methode(): MethodePaiement { return MethodePaiement::from((string) $this->ligne['methode']); }
    public function statut(): StatutPaiement { return StatutPaiement::from((string) $this->ligne['statut']); }
    public function datePaiement(): \DateTimeImmutable { return $this->date('date_paiement'); }
    public function carteMasquee(): ?string { return $this->ligne['carte_masquee'] ?? null; }

    public static function enregistrerPaiement(int $idCommande, MethodePaiement $methode, string $jeton, ?string $carte4Derniers, string $titulaire, int $idUtilisateur): void
    {
        Database::appeler('enregistrerPaiement', [$idCommande, $methode->value, $jeton, $carte4Derniers, $titulaire, $idUtilisateur]);
    }

    /** @return list<self> */
    public static function tous(): array
    {
        return self::depuisLignes(Database::lignes(
            'SELECT * FROM v_paiements_securises ORDER BY date_paiement DESC', [], Database::ADMIN));
    }

    public static function pourCommande(int $idCommande): ?self
    {
        return self::depuisLigne(Database::ligne(
            'SELECT * FROM v_paiements_securises WHERE id_commande = ?', [$idCommande], Database::ADMIN));
    }
}
