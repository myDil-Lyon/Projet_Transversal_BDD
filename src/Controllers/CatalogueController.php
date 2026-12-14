<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Produit;

final class CatalogueController extends Controller
{
    public function accueil(): void
    {
        $this->afficher('catalogue/accueil', [
            'titre'      => 'Accueil',
            'categories' => Categorie::toutes(),
        ]);
    }

    public function categorie(int $id): void
    {
        $categorie = Categorie::trouver($id);
        if ($categorie === null) {
            $this->introuvable('Catégorie introuvable');
            return;
        }
        $this->afficher('catalogue/categorie', [
            'titre'     => $categorie->nom(),
            'categorie' => $categorie,
            'produits'  => $categorie->afficherProduitsCategorie(),
        ]);
    }

    public function produit(int $id): void
    {
        $produit = Produit::trouver($id);
        if ($produit === null) {
            $this->introuvable('Produit introuvable');
            return;
        }
        $this->afficher('catalogue/produit', [
            'titre'     => $produit->nom(),
            'produit'   => $produit,
            'avis'      => $produit->avisProduit(),
            'peutNoter' => Auth::estConnecte() && Commande::produitRecu((int) Auth::id(), $id),
        ]);
    }

    /** Auteurs et licences des photos (obligation des licences Creative Commons). */
    public function creditsPhotos(): void
    {
        $fichier = dirname(__DIR__, 2) . '/public/img/produits/credits.json';
        $credits = is_file($fichier) ? (json_decode((string) file_get_contents($fichier), true) ?: []) : [];
        ksort($credits, SORT_NUMERIC);
        $noms = [];
        foreach (Produit::trouverPlusieurs(array_map('intval', array_keys($credits))) as $p) {
            $noms[$p->id()] = $p->nom();
        }
        $this->afficher('catalogue/credits_photos', ['titre' => 'Crédits photos', 'credits' => $credits, 'noms' => $noms]);
    }

    public function recherche(): void
    {
        $terme = mb_substr($this->parametre('q'), 0, 100);
        $produits = [];
        $erreur = null;
        if ($terme !== '') {
            try {
                $produits = Produit::rechercherProduits($terme);
            } catch (ErreurMetier $e) {
                $erreur = $e->getMessage();
            }
        }
        $this->afficher('catalogue/recherche', [
            'titre'    => $terme !== '' ? "Recherche : {$terme}" : 'Recherche',
            'terme'    => $terme,
            'produits' => $produits,
            'erreur'   => $erreur,
        ]);
    }
}
