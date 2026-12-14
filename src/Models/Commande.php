<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

final class Commande extends Entite
{
    public function id(): int { return (int) $this->ligne['id_commande']; }
    public function client(): ?string { return $this->ligne['client'] ?? null; }
    public function dateCommande(): \DateTimeImmutable { return $this->date('date_commande'); }
    public function statut(): StatutCommande { return StatutCommande::from((string) $this->ligne['statut']); }
    public function montantTotal(): float { return (float) $this->ligne['montant_total']; }
    public function adresseLivraison(): string { return (string) $this->ligne['adresse_livraison']; }

    public function livraison(): Livraison
    {
        return new Livraison($this->ligne);
    }

    // ------------------------------------------------------------ côté client

    /** Crée la commande en tout ou rien (procédure passerCommande + triggers). */
    public static function passerCommande(int $idUtilisateur, string $rue, string $codePostal, string $ville, Panier $panier): int
    {
        if ($panier->estVide()) {
            throw new ErreurMetier('Le panier est vide ou invalide');
        }
        if ($rue === '' || $ville === '' || mb_strlen($rue) > 255 || mb_strlen($ville) > 100) {
            throw new ErreurMetier('Adresse de livraison incomplète');
        }
        if (!preg_match('/^[0-9A-Za-z -]{3,10}$/', $codePostal)) {
            throw new ErreurMetier('Code postal invalide');
        }
        return (int) Database::appelerAvecSortie('passerCommande',
            [$idUtilisateur, $rue, $codePostal, $ville, $panier->versJson()]);
    }

    /** @return list<self> */
    public static function pourClient(int $idUtilisateur): array
    {
        return self::depuisLignes(Database::appeler('mesCommandes', [$idUtilisateur]));
    }

    /** Une commande, seulement si elle appartient au client. */
    public static function trouverPourClient(int $idCommande, int $idUtilisateur): ?self
    {
        foreach (self::pourClient($idUtilisateur) as $commande) {
            if ($commande->id() === $idCommande) {
                return $commande;
            }
        }
        return null;
    }

    /** @return list<LigneCommande> la procédure refuse la commande d'un autre client */
    public function lignesClient(int $idUtilisateur): array
    {
        return LigneCommande::depuisLignes(Database::appeler('detailCommande', [$this->id(), $idUtilisateur]));
    }

    /** La remise en stock et le remboursement sont faits par trigger. */
    public function annulerCommande(int $idUtilisateur): void
    {
        Database::appeler('annulerCommande', [$this->id(), $idUtilisateur]);
    }

    /**
     * Paiement : le prestataire (simulé) renvoie un jeton ; seuls le jeton et
     * les 4 derniers chiffres de la carte sont enregistrés.
     */
    public function payer(MethodePaiement $methode, string $titulaire, int $idUtilisateur): void
    {
        if ($this->statut() !== StatutCommande::EnAttente) {
            throw new ErreurMetier("Cette commande n'est pas en attente de paiement");
        }
        if ($titulaire === '' || mb_strlen($titulaire) > 150) {
            throw new ErreurMetier('Le nom du titulaire est obligatoire');
        }
        $autorisation = PrestatairePaiementSimule::autoriser($methode, $this->montantTotal());
        Paiement::enregistrerPaiement($this->id(), $methode, $autorisation['jeton'], $autorisation['carte_4_derniers'], $titulaire, $idUtilisateur);
    }

    // ------------------------------------------------------------ administration

    /** @return list<self> */
    public static function toutes(?StatutCommande $statut = null): array
    {
        $sql = 'SELECT * FROM v_commandes';
        $params = [];
        if ($statut) {
            $sql .= ' WHERE statut = ?';
            $params[] = $statut->value;
        }
        return self::depuisLignes(Database::lignes($sql . ' ORDER BY id_commande DESC', $params, Database::ADMIN));
    }

    public static function trouver(int $id): ?self
    {
        return self::depuisLigne(Database::ligne('SELECT * FROM v_commandes WHERE id_commande = ?', [$id], Database::ADMIN));
    }

    /** @return list<LigneCommande> */
    public function lignesAdmin(): array
    {
        return LigneCommande::depuisLignes(Database::lignes(
            'SELECT * FROM v_details_commandes WHERE id_commande = ?', [$this->id()], Database::ADMIN));
    }

    public function expedierCommande(string $transporteur, string $numeroSuivi): void
    {
        Database::appeler('expedierCommande', [$this->id(), $transporteur, $numeroSuivi], Database::ADMIN);
    }

    public function confirmerLivraison(): void
    {
        Database::appeler('confirmerLivraison', [$this->id()], Database::ADMIN);
    }

    public function paiement(): ?Paiement
    {
        return Paiement::pourCommande($this->id());
    }

    /** @return list<string> lignes CSV produites par la procédure exporterCommandesCSV */
    public static function exporterCommandesCSV(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        return array_column(Database::appeler('exporterCommandesCSV',
            [$debut->format('Y-m-d'), $fin->format('Y-m-d')], Database::ADMIN), 'ligne');
    }
}
