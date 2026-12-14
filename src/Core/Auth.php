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

    /**
     * Relit le compte en base à chaque page : un compte désactivé est
     * déconnecté, un changement de rôle s'applique tout de suite.
     */
    public static function synchroniser(): void
    {
        $u = Session::get('utilisateur');
        if (!$u) {
            return;
        }
        $compte = Utilisateur::monProfil((int) $u['id']);
        if ($compte === null) {
            Session::retirer('utilisateur');
            Session::regenerer();
            Session::flash('info', 'Ce compte a été désactivé.');
            return;
        }
        $u['role'] = $compte->role()->value;
        Session::set('utilisateur', $u);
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

    /** Met à jour le nom affiché après une modification du profil. */
    public static function rafraichir(string $prenom, string $nom): void
    {
        $u = Session::get('utilisateur');
        if ($u) {
            $u['prenom'] = $prenom;
            $u['nom'] = $nom;
            Session::set('utilisateur', $u);
        }
    }
}
