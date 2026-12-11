<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

final class Utilisateur extends Entite
{
    public const LONGUEUR_MIN_MOT_DE_PASSE = 8;

    public function id(): int { return (int) $this->ligne['id_utilisateur']; }
    public function nom(): string { return (string) $this->ligne['nom']; }
    public function prenom(): string { return (string) $this->ligne['prenom']; }
    public function nomComplet(): string { return $this->prenom() . ' ' . $this->nom(); }
    public function email(): string { return (string) $this->ligne['email']; }
    public function telephone(): ?string { return $this->ligne['telephone'] ?? null; }
    public function role(): Role { return Role::from((string) $this->ligne['role']); }
    public function actif(): bool { return (bool) ($this->ligne['actif'] ?? true); }
    public function dateCreation(): ?\DateTimeImmutable { return $this->date('date_creation'); }
    public function nbCommandes(): int { return (int) ($this->ligne['nb_commandes'] ?? 0); }

    // ------------------------------------------------------------ inscription et connexion

    /** Le mot de passe est haché ici, en PHP : la base ne le voit jamais en clair. */
    public static function inscrireUtilisateur(string $nom, string $prenom, string $email, string $motDePasse): self
    {
        if ($nom === '' || $prenom === '') {
            throw new ErreurMetier('Le nom et le prénom sont obligatoires');
        }
        self::validerMotDePasse($motDePasse);
        $id = (int) Database::appelerAvecSortie('inscrireUtilisateur',
            [$nom, $prenom, $email, password_hash($motDePasse, PASSWORD_DEFAULT)]);
        return self::monProfil($id) ?? throw new \LogicException('Compte créé introuvable');
    }

    /**
     * Renvoie l'utilisateur si l'e-mail et le mot de passe sont bons, sinon null.
     * Le message d'erreur reste le même dans les deux cas, pour ne pas révéler
     * quels comptes existent.
     */
    public static function authentifier(string $email, string $motDePasse): ?self
    {
        $ligne = Database::appeler('obtenirUtilisateurParEmail', [$email])[0] ?? null;
        // compte bloqué après 5 échecs (RG23) : on ne teste même pas le mot de passe
        $minutes = (int) ($ligne['minutes_blocage'] ?? 0);
        if ($minutes > 0) {
            throw new ErreurMetier("Trop de tentatives échouées. Réessayez dans {$minutes} minute" . ($minutes > 1 ? 's' : '') . '.');
        }
        // même temps de calcul, que le compte existe ou non
        $hash = $ligne['mot_de_passe_hash'] ?? '$2y$12$NYS1d0Rxvx1sAQZ8BsgALO10i79EXTmoaWNDh6VaEu2pCySzv3T06';
        if (!password_verify($motDePasse, $hash) || $ligne === null) {
            if ($ligne !== null) {
                Database::appeler('enregistrerEchecConnexion', [$email]);
            }
            return null;
        }
        if ((int) $ligne['tentatives_echec'] > 0) {
            Database::appeler('reinitialiserEchecsConnexion', [(int) $ligne['id_utilisateur']]);
        }
        // algorithme de hachage renforcé depuis l'inscription : on met le hash à jour
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            Database::appeler('changerMotDePasse', [(int) $ligne['id_utilisateur'], password_hash($motDePasse, PASSWORD_DEFAULT)]);
        }
        unset($ligne['mot_de_passe_hash'], $ligne['tentatives_echec'], $ligne['minutes_blocage']);
        return new self($ligne);
    }

    /** Profil d'un compte actif (sans le hash du mot de passe). */
    public static function monProfil(int $id): ?self
    {
        return self::depuisLigne(Database::appeler('monProfil', [$id])[0] ?? null);
    }

    // ------------------------------------------------------------ espace client

    public function modifierProfil(string $nom, string $prenom, string $telephone): void
    {
        Database::appeler('modifierProfil', [$this->id(), $nom, $prenom, $telephone ?: null]);
    }

    public function changerMotDePasse(string $ancien, string $nouveau): void
    {
        if (self::authentifier($this->email(), $ancien) === null) {
            throw new ErreurMetier('Le mot de passe actuel est incorrect');
        }
        self::validerMotDePasse($nouveau);
        Database::appeler('changerMotDePasse', [$this->id(), password_hash($nouveau, PASSWORD_DEFAULT)]);
    }

    /** @return list<CarnetAdresse> */
    public function mesAdresses(): array
    {
        return CarnetAdresse::depuisLignes(Database::appeler('mesAdresses', [$this->id()]));
    }

    public function ajouterAdresse(string $libelle, string $rue, string $codePostal, string $ville, string $pays): int
    {
        if (!preg_match('/^[0-9A-Za-z -]{3,10}$/', $codePostal)) {
            throw new ErreurMetier('Code postal invalide');
        }
        return (int) Database::appelerAvecSortie('ajouterAdresse',
            [$this->id(), $libelle, $rue, $codePostal, $ville, $pays ?: null]);
    }

    public function retirerAdresse(int $idAdresse): void
    {
        Database::appeler('retirerAdresse', [$this->id(), $idAdresse]);
    }

    public function definirAdresseParDefaut(int $idAdresse): void
    {
        Database::appeler('definirAdresseParDefaut', [$this->id(), $idAdresse]);
    }

    /** @return list<Commande> */
    public function mesCommandes(): array
    {
        return Commande::pourClient($this->id());
    }

    public function donnerAvis(int $idProduit, int $note, string $commentaire): void
    {
        if (mb_strlen($commentaire) > 1000) {
            throw new ErreurMetier('Le commentaire est limité à 1000 caractères');
        }
        Database::appeler('donnerAvis', [$this->id(), $idProduit, $note, $commentaire]);
    }

    // ------------------------------------------------------------ administration

    /** @return list<self> tous les comptes (vue v_utilisateurs, sans hash) */
    public static function tous(): array
    {
        return self::depuisLignes(Database::lignes(
            'SELECT u.*, nbCommandesClient(u.id_utilisateur) AS nb_commandes
               FROM v_utilisateurs u ORDER BY u.role, u.nom, u.prenom', [], Database::ADMIN));
    }

    public static function trouverAdmin(int $id): ?self
    {
        return self::depuisLigne(Database::ligne('SELECT * FROM v_utilisateurs WHERE id_utilisateur = ?', [$id], Database::ADMIN));
    }

    /** Un compte n'est jamais supprimé, il est désactivé (RG4). */
    public function definirActif(bool $actif): void
    {
        Database::modifier('UPDATE utilisateurs SET actif = ? WHERE id_utilisateur = ?', [(int) $actif, $this->id()]);
    }

    public function definirRole(Role $role): void
    {
        Database::modifier('UPDATE utilisateurs SET role = ? WHERE id_utilisateur = ?', [$role->value, $this->id()]);
    }

    private static function validerMotDePasse(string $motDePasse): void
    {
        if (mb_strlen($motDePasse) < self::LONGUEUR_MIN_MOT_DE_PASSE
            || !preg_match('/[A-Za-z]/', $motDePasse) || !preg_match('/\d/', $motDePasse)) {
            throw new ErreurMetier('Le mot de passe doit contenir au moins 8 caractères, dont une lettre et un chiffre');
        }
        if (strlen($motDePasse) > 72) {   // limite de bcrypt
            throw new ErreurMetier('Le mot de passe est trop long (72 caractères au plus)');
        }
    }
}
