<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Courrier;
use App\Core\ErreurMetier;
use App\Core\Session;
use App\Models\Fournisseur;
use App\Models\Justificatif;

/** L'administrateur invite des fournisseurs et approuve les demandes d'inscription. */
final class FournisseurController extends Controller
{
    public function index(): void
    {
        $this->exigerAdmin();
        $this->afficher('admin/fournisseurs', ['titre' => 'Fournisseurs', 'fournisseurs' => Fournisseur::tous(),
            'pieces' => Justificatif::toutesParFournisseur()]);
    }

    public function inviter(): void
    {
        $this->verifierCsrf();
        $this->exigerAdmin();
        try {
            $email = $this->texte('email');
            $jeton = Fournisseur::inviter($this->texte('nom'), $this->texte('prenom'), $email, $this->texte('boutique'));
        } catch (ErreurMetier $e) {
            Session::memoriserSaisie($_POST);
            Session::flash('erreur', $e->getMessage());
            $this->rediriger('/admin/fournisseurs');
        }
        $this->envoyerInvitation($email, $jeton);
    }

    public function relancer(int $id): void
    {
        $this->verifierCsrf();
        $fournisseur = $this->fournisseur($id);
        try {
            $jeton = $fournisseur->renouvelerInvitation();
        } catch (ErreurMetier $e) {
            Session::flash('erreur', $e->getMessage());
            $this->rediriger('/admin/fournisseurs');
        }
        $this->envoyerInvitation($fournisseur->email(), $jeton);
    }

    public function decider(int $id): void
    {
        $this->verifierCsrf();
        $fournisseur = $this->fournisseur($id);
        $approuve = $this->texte('decision') === 'approuver';
        try {
            $fournisseur->decider($approuve);
        } catch (ErreurMetier $e) {
            Session::flash('erreur', $e->getMessage());
            $this->rediriger('/admin/fournisseurs');
        }
        $envoye = Courrier::envoyer($fournisseur->email(), 'Comptoir : réponse à votre demande', $approuve
            ? "Bonjour,\n\nVotre boutique « {$fournisseur->boutique()} » est approuvée. Connectez-vous pour ajouter vos produits :\n"
                . $this->adresseSite() . "/connexion\n"
            : "Bonjour,\n\nVotre demande pour la boutique « {$fournisseur->boutique()} » n'a pas été retenue.\n");
        Session::flash('succes', ($approuve ? 'Boutique approuvée.' : 'Demande refusée.')
            . ($envoye ? ' Un e-mail a été envoyé.' : ''));
        $this->rediriger('/admin/fournisseurs');
    }

    private function envoyerInvitation(string $email, string $jeton): never
    {
        $lien = $this->adresseSite() . '/invitation?jeton=' . $jeton;
        $envoye = Courrier::envoyer($email, 'Comptoir : invitation fournisseur',
            "Bonjour,\n\nUn compte fournisseur a été créé pour vous sur Comptoir.\n"
            . "Choisissez votre mot de passe avec ce lien, valable 7 jours et utilisable une fois :\n\n{$lien}\n");
        Session::flash($envoye ? 'succes' : 'info', $envoye
            ? "Invitation envoyée à {$email}."
            : "Compte créé, mais l'e-mail n'a pas pu partir. Transmettez ce lien à {$email} : {$lien}");
        $this->rediriger('/admin/fournisseurs');
    }

    /** Adresse configurée, jamais l'en-tête Host (qu'un attaquant peut choisir). */
    private function adresseSite(): string
    {
        return rtrim((string) Config::get('APP_URL', 'http://localhost:8080'), '/');
    }

    private function fournisseur(int $id): Fournisseur
    {
        $this->exigerAdmin();
        $fournisseur = Fournisseur::trouver($id);
        if ($fournisseur === null) {
            $this->introuvable('Fournisseur introuvable');
            exit;
        }
        return $fournisseur;
    }
}
