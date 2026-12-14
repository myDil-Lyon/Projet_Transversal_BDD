<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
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
        $this->afficher('compte/commandes', [
            'titre'     => 'Mes commandes',
            'commandes' => Commande::pourClient($idUtilisateur),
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
}
