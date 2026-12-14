<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

final class Commande extends Entite
{
    public function id(): int { return (int) $this->ligne['id_commande']; }
    public function idUtilisateur(): ?int { return isset($this->ligne['id_utilisateur']) ? (int) $this->ligne['id_utilisateur'] : null; }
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
    public static function passerCommande(int $idUtilisateur, int $idAdresse, Panier $panier): int
    {
        if ($panier->estVide()) {
            throw new ErreurMetier('Le panier est vide ou invalide');
        }
        return (int) Database::appelerAvecSortie('passerCommande', [$idUtilisateur, $idAdresse, $panier->versJson()]);
    }

    /** @return list<self> */
    public static function pourClient(int $idUtilisateur): array
    {
        return self::depuisLignes(Database::appeler('mesCommandes', [$idUtilisateur]));
    }

    /** Le client a-t-il reçu ce produit ? (même règle que le trigger des avis, RG22) */
    public static function produitRecu(int $idUtilisateur, int $idProduit): bool
    {
        foreach (self::pourClient($idUtilisateur) as $commande) {
            if ($commande->statut() !== StatutCommande::Livree) {
                continue;
            }
            foreach ($commande->lignes($idUtilisateur) as $ligne) {
                if ($ligne->idProduit() === $idProduit) {
                    return true;
                }
            }
        }
        return false;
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

    /**
     * Lignes de la commande. $idUtilisateur = client connecté ; null pour un
     * administrateur (la procédure vérifie alors seulement que la commande existe).
     *
     * @return list<LigneCommande>
     */
    public function lignes(?int $idUtilisateur): array
    {
        $role = $idUtilisateur === null ? Database::ADMIN : Database::CLIENT;
        return LigneCommande::depuisLignes(Database::appeler('detailCommande', [$this->id(), $idUtilisateur], $role));
    }

    /** La remise en stock et le remboursement sont faits par trigger (RG13, RG17). */
    public function annulerCommande(?int $idUtilisateur): void
    {
        $role = $idUtilisateur === null ? Database::ADMIN : Database::CLIENT;
        Database::appeler('annulerCommande', [$this->id(), $idUtilisateur], $role);
    }

    /**
     * Paiement : le prestataire (simulé) renvoie un jeton ; seuls le jeton et
     * les 4 derniers chiffres de la carte sont enregistrés (RG16).
     */
    public function payer(MethodePaiement $methode, string $titulaire, int $idUtilisateur): void
    {
        if ($this->statut() !== StatutCommande::EnAttente) {
            throw new ErreurMetier("Cette commande n'est pas en attente de paiement");
        }
        if ($titulaire === '') {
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
        return self::depuisLignes(Database::lignes($sql . ' ORDER BY date_commande DESC', $params, Database::ADMIN));
    }

    public static function trouver(int $id): ?self
    {
        return self::depuisLigne(Database::ligne('SELECT * FROM v_commandes WHERE id_commande = ?', [$id], Database::ADMIN));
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

    /** @return list<array<string, mixed>> lignes de l'export CSV (rapportDetailsCommandes) */
    public static function rapportDetailsCommandes(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        if ($debut > $fin) {
            throw new ErreurMetier('Période invalide');
        }
        return Database::appeler('rapportDetailsCommandes', [$debut->format('Y-m-d'), $fin->format('Y-m-d')], Database::ADMIN);
    }

    /** @return array<string, mixed> indicateurs de la page d'accueil de l'administration */
    public static function tableauDeBord(): array
    {
        return Database::appeler('tableauDeBord', [], Database::ADMIN)[0] ?? [];
    }

    /** @return list<array<string, mixed>> procédure à curseur rapportVentesMensuel */
    public static function rapportVentesMensuel(int $annee, int $mois): array
    {
        return Database::appeler('rapportVentesMensuel', [$annee, $mois], Database::ADMIN);
    }
}
