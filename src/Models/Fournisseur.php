<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

/** Boutique d'un fournisseur (procédures du script 03 et vue v_fournisseurs). */
final class Fournisseur extends Entite
{
    public function id(): int { return (int) $this->ligne['id_utilisateur']; }
    public function boutique(): string { return (string) $this->ligne['nom_boutique']; }
    public function nomComplet(): string { return $this->ligne['prenom'] . ' ' . $this->ligne['nom']; }
    public function email(): string { return (string) $this->ligne['email']; }
    public function justification(): ?string { return $this->ligne['justification'] ?? null; }
    public function statut(): string { return (string) $this->ligne['statut']; }
    public function invitationEnAttente(): bool { return (bool) ($this->ligne['invitation_en_attente'] ?? false); }
    public function dateDemande(): \DateTimeImmutable { return $this->date('date_demande'); }
    /** Pièces encore à fournir (texte lisible), ou null si le dossier est complet. */
    public function piecesManquantes(): ?string { return $this->ligne['pieces_manquantes'] ?? null; }
    public function approuve(): bool { return $this->statut() === 'approuve'; }

    // ------------------------------------------------------------ public

    /** Inscription en ligne : la boutique reste « en attente » jusqu'à la décision de l'administrateur. */
    public static function inscrire(string $nom, string $prenom, string $email, string $motDePasse,
                                    string $boutique, string $justification): void
    {
        self::validerLongueurs($nom, $prenom, $email, $boutique);
        if (mb_strlen($justification) > 1000) {
            throw new ErreurMetier('La présentation est trop longue (1000 caractères au plus)');
        }
        Utilisateur::validerMotDePasse($motDePasse);
        Database::appelerAvecSortie('inscrireFournisseur',
            [$nom, $prenom, $email, password_hash($motDePasse, PASSWORD_DEFAULT), $boutique, $justification]);
    }

    /** Suivi d'une invitation : renvoie l'e-mail du compte activé. */
    public static function activerInvitation(string $jeton, string $motDePasse): string
    {
        Utilisateur::validerMotDePasse($motDePasse);
        return (string) Database::appelerAvecSortie('activerInvitation',
            [self::empreinte($jeton), password_hash($motDePasse, PASSWORD_DEFAULT)]);
    }

    // ------------------------------------------------------------ espace fournisseur

    /** @return array{nom_boutique: string, statut: string}|null */
    public static function maBoutique(int $id): ?array
    {
        return Database::appeler('maBoutique', [$id], Database::FOURNISSEUR)[0] ?? null;
    }

    public static function renommerBoutique(int $id, string $boutique): void
    {
        if (mb_strlen($boutique) > 150) {
            throw new ErreurMetier('Le nom de la boutique est trop long (150 caractères au plus)');
        }
        Database::appeler('renommerBoutique', [$id, $boutique], Database::FOURNISSEUR);
    }

    // ------------------------------------------------------------ administration

    /** @return list<self> les demandes en attente d'abord */
    public static function tous(): array
    {
        return self::depuisLignes(Database::lignes(
            "SELECT * FROM v_fournisseurs ORDER BY statut <> 'en_attente', nom_boutique", [], Database::ADMIN));
    }

    public static function trouver(int $id): ?self
    {
        return self::depuisLigne(Database::ligne(
            'SELECT * FROM v_fournisseurs WHERE id_utilisateur = ?', [$id], Database::ADMIN));
    }

    /** Crée le compte et renvoie le jeton à mettre dans le lien d'invitation. */
    public static function inviter(string $nom, string $prenom, string $email, string $boutique): string
    {
        self::validerLongueurs($nom, $prenom, $email, $boutique);
        $jeton = bin2hex(random_bytes(32));
        Database::appelerAvecSortie('inviterFournisseur',
            [$nom, $prenom, $email, $boutique, self::empreinte($jeton)], Database::ADMIN);
        return $jeton;
    }

    public function renouvelerInvitation(): string
    {
        $jeton = bin2hex(random_bytes(32));
        Database::appeler('renouvelerInvitation', [$this->id(), self::empreinte($jeton)], Database::ADMIN);
        return $jeton;
    }

    public function decider(bool $approuve): void
    {
        Database::appeler('deciderFournisseur', [$this->id(), (int) $approuve], Database::ADMIN);
    }

    /** La base ne garde que l'empreinte : la lire ne permet pas de fabriquer un lien. */
    private static function empreinte(string $jeton): string
    {
        return hash('sha256', $jeton);
    }

    private static function validerLongueurs(string $nom, string $prenom, string $email, string $boutique): void
    {
        if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100 || mb_strlen($boutique) > 150 || mb_strlen($email) > 255) {
            throw new ErreurMetier('Un des champs est trop long');
        }
    }
}
