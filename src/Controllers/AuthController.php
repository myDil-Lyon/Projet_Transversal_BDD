<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Core\Session;
use App\Models\Utilisateur;

final class AuthController extends Controller
{
    public function connexion(): void
    {
        if (Auth::estConnecte()) {
            $this->rediriger(Auth::accueil());
        }
        $this->afficher('auth/connexion', ['titre' => 'Connexion']);
    }

    public function seConnecter(): void
    {
        $this->verifierCsrf();
        try {
            $utilisateur = Utilisateur::authentifier($this->texte('email'), (string) ($_POST['mot_de_passe'] ?? ''));
        } catch (ErreurMetier $e) {   // compte temporairement bloqué après trop d'échecs
            Session::memoriserSaisie($_POST);
            Session::flash('erreur', $e->getMessage());
            $this->rediriger('/connexion');
        }
        if ($utilisateur === null) {
            Session::memoriserSaisie($_POST);
            Session::flash('erreur', 'E-mail ou mot de passe incorrect.');
            $this->rediriger('/connexion');
        }
        Auth::connecter($utilisateur);
        Session::flash('succes', 'Bonjour ' . $utilisateur->prenom() . ' !');
        $this->rediriger($this->apresConnexion());
    }

    public function inscription(): void
    {
        if (Auth::estConnecte()) {
            $this->rediriger('/mon-compte');
        }
        $this->afficher('auth/inscription', ['titre' => 'Créer un compte']);
    }

    public function sInscrire(): void
    {
        $this->verifierCsrf();
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
        try {
            if ($motDePasse !== ($_POST['mot_de_passe_confirmation'] ?? null)) {
                throw new ErreurMetier('Les deux mots de passe ne sont pas identiques');
            }
            $utilisateur = Utilisateur::inscrireUtilisateur($this->texte('nom'), $this->texte('prenom'), $this->texte('email'), $motDePasse);
        } catch (ErreurMetier $e) {
            Session::memoriserSaisie($_POST);
            Session::flash('erreur', $e->getMessage());
            $this->rediriger('/inscription');
        }
        Auth::connecter($utilisateur);
        Session::flash('succes', 'Votre compte est créé. Bienvenue !');
        $this->rediriger($this->apresConnexion());
    }

    public function deconnexion(): void
    {
        $this->verifierCsrf();
        Auth::deconnecter();
        Session::demarrer();
        Session::flash('info', 'Vous êtes déconnecté.');
        $this->rediriger('/');
    }

    /** Retour à la page demandée avant la connexion (une commande en cours, par exemple). */
    private function apresConnexion(): string
    {
        $cible = Session::get('apres_connexion');
        Session::retirer('apres_connexion');
        return is_string($cible) ? $cible : Auth::accueil();
    }
}
