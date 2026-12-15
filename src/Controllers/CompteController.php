<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Utilisateur;
use App\Models\Fournisseur;
use App\Core\ErreurMetier;
use App\Core\Auth;
use App\Models\Commande;
use App\Models\Produit;
use App\Models\StatutCommande;

/**
 * Espace client : suivi de ses commandes. L'identifiant du client vient
 * TOUJOURS de la session, jamais de l'URL ni du formulaire.
 */
final class CompteController extends Controller
{
    public function commandes(): void
    {
        $idUtilisateur = $this->exigerConnexion();
        $commandes = Commande::pourClient($idUtilisateur);
        // articles de chaque commande (la procédure vérifie qu'elle appartient au client)
        $articles = [];
        $ids = [];
        foreach ($commandes as $c) {
            $articles[$c->id()] = $c->lignesClient($idUtilisateur);
            foreach ($articles[$c->id()] as $l) {
                $ids[] = $l->idProduit();
            }
        }
        $this->afficher('compte/commandes', [
            'titre'     => 'Mes commandes',
            'commandes' => $commandes,
            'articles'  => $articles,
            'enVente'   => Produit::trouverPlusieurs(array_values(array_unique($ids))),
        ]);
    }

    public function commande(int $id): void
    {
        $idUtilisateur = $this->exigerConnexion();
        $commande = Commande::trouverPourClient($id, $idUtilisateur);
        if ($commande === null) {
            $this->introuvable('Commande introuvable');
            return;
        }
        $lignes = $commande->lignesClient($idUtilisateur);
        $this->afficher('compte/commande', [
            'titre'    => "Commande n° {$id}",
            'commande' => $commande,
            'lignes'   => $lignes,
            // les produits retirés de la vente n'ont plus de page
            'enVente'  => Produit::trouverPlusieurs(array_map(fn ($l) => $l->idProduit(), $lignes)),
        ]);
    }

    public function annulerCommande(int $id): void
    {
        $this->verifierCsrf();
        $idUtilisateur = $this->exigerConnexion();
        $commande = Commande::trouverPourClient($id, $idUtilisateur);
        if ($commande === null) {
            $this->introuvable('Commande introuvable');
            return;
        }
        $this->tenter(fn () => $commande->annulerCommande($idUtilisateur),
            'Commande annulée. Les produits sont remis en stock' . ($commande->statut() === StatutCommande::Payee ? ' et votre paiement sera remboursé.' : '.'),
            "/mon-compte/commandes/{$id}");
    }

    // ------------------------------------------------------------ paramètres

    public function parametres(): void
    {
        $id = $this->exigerConnexion();
        $boutique = Auth::estFournisseur() ? Fournisseur::maBoutique($id) : null;
        $this->afficher('compte/parametres', ['titre' => 'Paramètres', 'boutique' => $boutique]);
    }

    public function modifierProfil(): void
    {
        $this->verifierCsrf();
        $id = $this->exigerConnexion();
        $this->tenter(function () use ($id) {
            Auth::connecter(Utilisateur::modifierProfil($id, Auth::utilisateur()['email'],
                (string) ($_POST['ancien_mot_de_passe'] ?? ''),
                $this->texte('nom'), $this->texte('prenom'), $this->texte('email')));
        }, 'Vos informations sont enregistrées.', '/mon-compte/parametres', '/mon-compte/parametres');
    }

    public function modifierMotDePasse(): void
    {
        $this->verifierCsrf();
        $id = $this->exigerConnexion();
        $this->tenter(function () use ($id) {
            $nouveau = (string) ($_POST['mot_de_passe'] ?? '');
            if ($nouveau !== ($_POST['mot_de_passe_confirmation'] ?? null)) {
                throw new ErreurMetier('Les deux mots de passe ne sont pas identiques');
            }
            Auth::connecter(Utilisateur::modifierMotDePasse($id, Auth::utilisateur()['email'],
                (string) ($_POST['ancien_mot_de_passe'] ?? ''), $nouveau));
        }, 'Votre mot de passe est changé.', '/mon-compte/parametres', '/mon-compte/parametres');
    }

    public function renommerBoutique(): void
    {
        $this->verifierCsrf();
        $id = $this->exigerFournisseur();
        $this->tenter(fn () => Fournisseur::renommerBoutique($id, $this->texte('boutique')),
            'Nom de la boutique enregistré.', '/mon-compte/parametres', '/mon-compte/parametres');
    }
}
