<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Core\Session;
use App\Models\Commande;
use App\Models\MethodePaiement;
use App\Models\Panier;
use App\Models\StatutCommande;
use App\Models\Utilisateur;

/** Tunnel de commande : panier → adresse → commande → paiement. */
final class CommandeController extends Controller
{
    /** Le panier du navigateur arrive ici (formulaire du panneau latéral). */
    public function recevoirPanier(): void
    {
        $this->verifierCsrf();
        $panier = Panier::depuisJson((string) ($_POST['panier'] ?? ''));
        if ($panier->estVide()) {
            Session::flash('erreur', 'Votre panier est vide.');
            $this->rediriger('/');
        }
        Session::set('panier', $panier->versJson());
        $this->rediriger('/commande/validation');
    }

    public function validation(): void
    {
        $idUtilisateur = $this->exigerConnexion();
        $panier = Panier::depuisJson((string) Session::get('panier', ''));
        if ($panier->estVide()) {
            Session::flash('info', 'Votre panier est vide.');
            $this->rediriger('/');
        }
        $client = Utilisateur::monProfil($idUtilisateur);
        $this->afficher('commande/validation', [
            'titre'    => 'Valider ma commande',
            'lignes'   => $panier->lignes(),
            'total'    => $panier->total(),
            'adresses' => $client?->mesAdresses() ?? [],
        ]);
    }

    public function passer(): void
    {
        $this->verifierCsrf();
        $idUtilisateur = $this->exigerConnexion();
        $panier = Panier::depuisJson((string) Session::get('panier', ''));
        try {
            $idCommande = Commande::passerCommande($idUtilisateur, (int) $this->entier('id_adresse', 0), $panier);
        } catch (ErreurMetier $e) {
            // ex. « Stock insuffisant pour le produit #7 » : rien n'a été enregistré (ROLLBACK)
            Session::flash('erreur', $e->getMessage());
            $this->rediriger('/commande/validation');
        }
        Session::retirer('panier');
        Session::set('panier_a_vider', true);
        Session::flash('succes', "Commande n° {$idCommande} enregistrée.");
        $this->rediriger("/commande/{$idCommande}/paiement");
    }

    public function paiement(int $id): void
    {
        $idUtilisateur = $this->exigerConnexion();
        $commande = Commande::trouverPourClient($id, $idUtilisateur);
        if ($commande === null) {
            $this->introuvable('Commande introuvable');
            return;
        }
        if ($commande->statut() !== StatutCommande::EnAttente) {
            $this->rediriger("/mon-compte/commandes/{$id}");
        }
        $viderPanier = (bool) Session::get('panier_a_vider', false);
        Session::retirer('panier_a_vider');
        $this->afficher('commande/paiement', [
            'titre'       => 'Paiement',
            'commande'    => $commande,
            'lignes'      => $commande->lignes($idUtilisateur),
            'methodes'    => MethodePaiement::cases(),
            'viderPanier' => $viderPanier,
        ]);
    }

    public function payer(int $id): void
    {
        $this->verifierCsrf();
        $idUtilisateur = $this->exigerConnexion();
        $commande = Commande::trouverPourClient($id, $idUtilisateur);
        if ($commande === null) {
            $this->introuvable('Commande introuvable');
            return;
        }
        $methode = MethodePaiement::tryFrom($this->texte('methode'));
        $this->tenter(function () use ($commande, $methode) {
            if ($methode === null) {
                throw new ErreurMetier('Choisissez un moyen de paiement');
            }
            $commande->payer($methode, $this->texte('titulaire'));
        }, 'Paiement accepté. Merci pour votre commande !', "/mon-compte/commandes/{$id}", "/commande/{$id}/paiement");
    }
}
