<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Models\Commande;
use App\Models\Produit;
use App\Models\StatutCommande;
use App\Models\Utilisateur;

/**
 * Espace client. L'identifiant du client vient TOUJOURS de la session,
 * jamais de l'URL ni du formulaire : un client ne voit que ses données.
 */
final class CompteController extends Controller
{
    private function client(): Utilisateur
    {
        $id = $this->exigerConnexion();
        $client = Utilisateur::monProfil($id);
        if ($client === null) {          // compte désactivé entre-temps
            Auth::deconnecter();
            $this->rediriger('/connexion');
        }
        return $client;
    }

    public function tableau(): void
    {
        $client = $this->client();
        $this->afficher('compte/tableau', [
            'titre'     => 'Mon compte',
            'client'    => $client,
            'commandes' => array_slice($client->mesCommandes(), 0, 5),
        ]);
    }

    public function modifierProfil(): void
    {
        $this->verifierCsrf();
        $client = $this->client();
        $nom = $this->texte('nom');
        $prenom = $this->texte('prenom');
        $this->tenter(function () use ($client, $nom, $prenom) {
            $client->modifierProfil($nom, $prenom, $this->texte('telephone'));
            Auth::rafraichir($prenom, $nom);
        }, 'Profil mis à jour.', '/mon-compte');
    }

    public function changerMotDePasse(): void
    {
        $this->verifierCsrf();
        $client = $this->client();
        $this->tenter(function () use ($client) {
            if (($_POST['mot_de_passe'] ?? '') !== ($_POST['mot_de_passe_confirmation'] ?? null)) {
                throw new ErreurMetier('Les deux mots de passe ne sont pas identiques');
            }
            $client->changerMotDePasse((string) ($_POST['ancien_mot_de_passe'] ?? ''), (string) ($_POST['mot_de_passe'] ?? ''));
        }, 'Mot de passe modifié.', '/mon-compte');
    }

    // ------------------------------------------------------------ carnet d'adresses

    /** Ces adresses ne servent qu'à l'envoi des formulaires : un accès direct renvoie au compte. */
    public function versTableau(): void
    {
        $this->rediriger('/mon-compte');
    }

    public function adresses(): void
    {
        $client = $this->client();
        $this->afficher('compte/adresses', [
            'titre'    => "Mon carnet d'adresses",
            'adresses' => $client->mesAdresses(),
        ]);
    }

    public function ajouterAdresse(): void
    {
        $this->verifierCsrf();
        $client = $this->client();
        $retour = $this->texte('retour') === '/commande/validation' ? '/commande/validation' : '/mon-compte/adresses';
        $this->tenter(fn () => $client->ajouterAdresse(
            $this->texte('libelle'), $this->texte('rue'), $this->texte('code_postal'), $this->texte('ville'), $this->texte('pays')
        ), 'Adresse ajoutée.', $retour, $retour);
    }

    public function retirerAdresse(int $idAdresse): void
    {
        $this->verifierCsrf();
        $client = $this->client();
        $this->tenter(fn () => $client->retirerAdresse($idAdresse), 'Adresse retirée de votre carnet.', '/mon-compte/adresses');
    }

    public function adresseParDefaut(int $idAdresse): void
    {
        $this->verifierCsrf();
        $client = $this->client();
        $this->tenter(fn () => $client->definirAdresseParDefaut($idAdresse), 'Adresse par défaut modifiée.', '/mon-compte/adresses');
    }

    // ------------------------------------------------------------ commandes

    public function commandes(): void
    {
        $client = $this->client();
        $this->afficher('compte/commandes', [
            'titre'     => 'Mes commandes',
            'commandes' => $client->mesCommandes(),
        ]);
    }

    public function commande(int $id): void
    {
        $client = $this->client();
        $commande = Commande::trouverPourClient($id, $client->id());
        if ($commande === null) {
            $this->introuvable('Commande introuvable');
            return;
        }
        $lignes = $commande->lignes($client->id());
        $this->afficher('compte/commande', [
            'titre'    => "Commande n° {$id}",
            'commande' => $commande,
            'lignes'   => $lignes,
            // les produits retirés de la vente n'ont plus de page
            'enVente'  => Produit::trouverPlusieurs(array_map(fn ($l) => $l->idProduit(), $lignes)),
            'livree'   => $commande->statut() === StatutCommande::Livree,
        ]);
    }

    public function annulerCommande(int $id): void
    {
        $this->verifierCsrf();
        $client = $this->client();
        $commande = Commande::trouverPourClient($id, $client->id());
        if ($commande === null) {
            $this->introuvable('Commande introuvable');
            return;
        }
        $this->tenter(fn () => $commande->annulerCommande($client->id()),
            'Commande annulée. Les produits sont remis en stock' . ($commande->statut() === StatutCommande::Payee ? ' et votre paiement sera remboursé.' : '.'),
            "/mon-compte/commandes/{$id}");
    }

    /** Avis sur un produit : le trigger vérifie que le client l'a bien reçu (RG22). */
    public function donnerAvis(int $idProduit): void
    {
        $this->verifierCsrf();
        $client = $this->client();
        $this->tenter(fn () => $client->donnerAvis($idProduit, (int) $this->entier('note', 0), $this->texte('commentaire')),
            'Merci pour votre avis !', "/produit/{$idProduit}");
    }
}
