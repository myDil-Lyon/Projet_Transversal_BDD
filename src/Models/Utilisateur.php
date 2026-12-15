<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

/** Compte client, fournisseur ou administrateur : inscription et connexion. */
final class Utilisateur extends Entite
{
    public const LONGUEUR_MIN_MOT_DE_PASSE = 8;

    public function id(): int { return (int) $this->ligne['id_utilisateur']; }
    public function nom(): string { return (string) $this->ligne['nom']; }
    public function prenom(): string { return (string) $this->ligne['prenom']; }
    public function email(): string { return (string) $this->ligne['email']; }
    public function role(): Role { return Role::from((string) $this->ligne['role']); }

    /** Le mot de passe est haché ici, en PHP : la base ne le voit jamais en clair. */
    public static function inscrireUtilisateur(string $nom, string $prenom, string $email, string $motDePasse): self
    {
        if ($nom === '' || $prenom === '' || mb_strlen($nom) > 100 || mb_strlen($prenom) > 100) {
            throw new ErreurMetier('Le nom et le prénom sont obligatoires (100 caractères au plus)');
        }
        self::validerMotDePasse($motDePasse);
        Database::appelerAvecSortie('inscrireUtilisateur',
            [$nom, $prenom, $email, password_hash($motDePasse, PASSWORD_DEFAULT)]);
        return self::authentifier($email, $motDePasse) ?? throw new \LogicException('Compte créé introuvable');
    }

    /**
     * Renvoie l'utilisateur si l'e-mail et le mot de passe sont bons, sinon null.
     * Le message d'erreur reste le même dans les deux cas, pour ne pas révéler
     * quels comptes existent.
     */
    public static function authentifier(string $email, string $motDePasse): ?self
    {
        $ligne = Database::appeler('obtenirUtilisateurParEmail', [$email])[0] ?? null;
        // même temps de calcul, que le compte existe ou non
        $hash = $ligne['mot_de_passe_hash'] ?? '$2y$12$NYS1d0Rxvx1sAQZ8BsgALO10i79EXTmoaWNDh6VaEu2pCySzv3T06';
        if (!password_verify($motDePasse, $hash) || $ligne === null) {
            // 5 échecs de suite sur un même e-mail bloquent la connexion 15 minutes (règle dans la base)
            Database::appeler('enregistrerEchecConnexion', [$email]);
            return null;
        }
        Database::appeler('reinitialiserEchecsConnexion', [$email]);
        unset($ligne['mot_de_passe_hash']);
        return new self($ligne);
    }

    /** Modifie nom, prénom et e-mail, après vérification du mot de passe actuel. */
    public static function modifierProfil(int $id, string $emailActuel, string $motDePasse,
                                          string $nom, string $prenom, string $email): self
    {
        if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100 || mb_strlen($email) > 255) {
            throw new ErreurMetier('Un des champs est trop long');
        }
        self::confirmer($emailActuel, $motDePasse);
        Database::appeler('modifierProfil', [$id, $nom, $prenom, $email]);
        return self::confirmer($email, $motDePasse);
    }

    public static function modifierMotDePasse(int $id, string $email, string $ancien, string $nouveau): self
    {
        self::confirmer($email, $ancien);
        self::validerMotDePasse($nouveau);
        Database::appeler('modifierMotDePasse', [$id, password_hash($nouveau, PASSWORD_DEFAULT)]);
        return self::confirmer($email, $nouveau);
    }

    private static function confirmer(string $email, string $motDePasse): self
    {
        return self::authentifier($email, $motDePasse)
            ?? throw new ErreurMetier('Mot de passe actuel incorrect');
    }

    public static function validerMotDePasse(string $motDePasse): void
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
