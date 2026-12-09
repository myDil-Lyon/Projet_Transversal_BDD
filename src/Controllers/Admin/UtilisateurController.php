<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Core\Session;
use App\Models\Role;
use App\Models\Utilisateur;

final class UtilisateurController extends Controller
{
    public function index(): void
    {
        $this->exigerAdmin();
        $this->afficher('admin/utilisateurs', ['titre' => 'Comptes', 'utilisateurs' => Utilisateur::tous()]);
    }

    public function activation(int $id): void
    {
        $this->verifierCsrf();
        $utilisateur = $this->autreUtilisateur($id);
        $actif = !$utilisateur->actif();
        $this->tenter(fn () => $utilisateur->definirActif($actif),
            $actif ? 'Compte réactivé.' : 'Compte désactivé : il ne peut plus se connecter.', '/admin/utilisateurs');
    }

    public function role(int $id): void
    {
        $this->verifierCsrf();
        $utilisateur = $this->autreUtilisateur($id);
        $this->tenter(function () use ($utilisateur) {
            $role = Role::tryFrom($this->texte('role')) ?? throw new ErreurMetier('Rôle invalide');
            $utilisateur->definirRole($role);
        }, 'Rôle modifié.', '/admin/utilisateurs');
    }

    /** Un administrateur ne peut ni se désactiver ni se retirer ses propres droits. */
    private function autreUtilisateur(int $id): Utilisateur
    {
        $idAdmin = $this->exigerAdmin();
        $utilisateur = Utilisateur::trouverAdmin($id);
        if ($utilisateur === null) {
            $this->introuvable('Compte introuvable');
            exit;
        }
        if ($utilisateur->id() === $idAdmin) {
            Session::flash('erreur', 'Vous ne pouvez pas modifier votre propre compte ici.');
            $this->rediriger('/admin/utilisateurs');
        }
        return $utilisateur;
    }
}
