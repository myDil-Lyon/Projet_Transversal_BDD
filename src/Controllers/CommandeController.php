<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Core\Session;
use App\Models\Commande;
use App\Models\MethodePaiement;
use App\Models\Panier;
use App\Models\Produit;
use App\Models\StatutCommande;

/** Tunnel de commande : panier → adresse → commande → paiement. */
final class CommandeController extends Controller
{
    /** Le panier du navigateur arrive ici (formulaire du panneau latéral). */
    public function recevoirPanier(): void
    {
        $this->verifierCsrf();
        $brut = trim((string) ($_POST['panier'] ?? ''));
        $panier = Panier::depuisJson($brut);
        if ($panier->estVide()) {
            // un panier envoyé mais rejeté (quantité hors limites, format invalide) n'est pas un panier vide
            $vide = in_array($brut, ['', '[]', '{}'], true);
            Session::flash('erreur', $vide ? 'Votre panier est vide.'
                : 'Votre panier n\'est pas valide : 50 produits différents et 99 exemplaires par produit au maximum.');
            $this->rediriger('/');
        }
        Session::set('panier', $panier->versJson());
        $this->rediriger('/commande/validation');
    }

    public function validation(): void
    {
        $this->exigerConnexion();
        $panier = Panier::depuisJson((string) Session::get('panier', ''));
        if ($panier->estVide()) {
            Session::flash('info', 'Votre panier est vide.');
            $this->rediriger('/');
        }
        // produits retirés de la vente depuis l'ajout au panier : on prévient et on les enlève
        $disponible = $panier->disponible();
        $retires = $panier->nombreLignes() - $disponible->nombreLignes();
        if ($retires > 0) {
            if ($disponible->estVide()) {
                Session::retirer('panier');
                Session::flash('erreur', 'Les articles de votre panier ne sont plus en vente.');
                $this->rediriger('/');
            }
            Session::set('panier', $disponible->versJson());
            Session::flash('info', $retires === 1 ? 'Un article n\'est plus en vente : il a été retiré de votre commande.'
                : "{$retires} articles ne sont plus en vente : ils ont été retirés de votre commande.");
            $panier = $disponible;
        }
        $this->afficher('commande/validation', [
            'titre'  => 'Valider ma commande',
            'lignes' => $panier->lignes(),
            'total'  => $panier->total(),
        ]);
    }

    public function passer(): void
    {
        $this->verifierCsrf();
        $idUtilisateur = $this->exigerConnexion();
        $panier = Panier::depuisJson((string) Session::get('panier', ''));
        try {
            $idCommande = Commande::passerCommande($idUtilisateur, $this->texte('rue'),
                $this->texte('code_postal'), $this->texte('ville'), $panier);
        } catch (ErreurMetier $e) {
            // ex. « Stock insuffisant pour le produit #7 » : rien n'a été enregistré (ROLLBACK)
            Session::memoriserSaisie($_POST);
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
        $lignes = $commande->lignesClient($idUtilisateur);
        $viderPanier = (bool) Session::get('panier_a_vider', false);
        Session::retirer('panier_a_vider');
        $this->afficher('commande/paiement', [
            'titre'       => 'Paiement',
            'commande'    => $commande,
            'lignes'      => $lignes,
            // photos des produits encore en vente (les autres n'ont pas de miniature)
            'enVente'     => Produit::trouverPlusieurs(array_map(fn ($l) => $l->idProduit(), $lignes)),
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
        $this->tenter(function () use ($commande, $methode, $idUtilisateur) {
            if ($methode === null) {
                throw new ErreurMetier('Choisissez un moyen de paiement');
            }
            $commande->payer($methode, $this->texte('titulaire'), $idUtilisateur);
        }, 'Paiement accepté. Merci pour votre commande !', "/mon-compte/commandes/{$id}", "/commande/{$id}/paiement");
    }
}
