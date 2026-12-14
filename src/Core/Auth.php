<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Role;
use App\Models\Utilisateur;

/**
 * Utilisateur connecté. La session ne garde que le strict nécessaire
 * (identifiant, nom affiché, e-mail, rôle) : jamais le hash du mot de passe.
 */
final class Auth
{
    public static function connecter(Utilisateur $utilisateur): void
    {
        Session::regenerer();
        Session::set('utilisateur', [
            'id'     => $utilisateur->id(),
            'prenom' => $utilisateur->prenom(),
            'nom'    => $utilisateur->nom(),
            'email'  => $utilisateur->email(),
            'role'   => $utilisateur->role()->value,
        ]);
    }

    public static function deconnecter(): void
    {
        Session::detruire();
    }

    public static function estConnecte(): bool
    {
        return Session::get('utilisateur') !== null;
    }

    public static function estAdmin(): bool
    {
        return (Session::get('utilisateur')['role'] ?? null) === Role::Admin->value;
    }

    public static function estFournisseur(): bool
    {
        return (Session::get('utilisateur')['role'] ?? null) === Role::Fournisseur->value;
    }

    /** Page d'arrivée selon le rôle. */
    public static function accueil(): string
    {
        return self::estAdmin() ? '/admin/commandes' : (self::estFournisseur() ? '/fournisseur' : '/mon-compte');
    }

    public static function id(): ?int
    {
        $u = Session::get('utilisateur');
        return $u ? (int) $u['id'] : null;
    }

    /** @return array{id: int, prenom: string, nom: string, email: string, role: string}|null */
    public static function utilisateur(): ?array
    {
        return Session::get('utilisateur');
    }
}
