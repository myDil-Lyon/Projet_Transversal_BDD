<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Core\Session;
use App\Models\Categorie;
use App\Models\Produit;

final class ProduitController extends Controller
{
    public function index(): void
    {
        $this->exigerAdmin();
        $idCategorie = (int) $this->parametre('categorie') ?: null;
        $this->afficher('admin/produits', [
            'titre'       => 'Produits',
            'produits'    => Produit::tousAdmin($this->parametre('q'), $idCategorie),
            'categories'  => Categorie::toutes(),
            'recherche'   => $this->parametre('q'),
            'idCategorie' => $idCategorie,
        ]);
    }

    public function nouveau(): void
    {
        $this->exigerAdmin();
        $this->afficher('admin/produit_nouveau', ['titre' => 'Nouveau produit', 'categories' => Categorie::toutes()]);
    }

    public function creer(): void
    {
        $this->verifierCsrf();
        $this->exigerAdmin();
        try {
            $prix = $this->decimal('prix');
            $stock = $this->entier('stock');
            if ($prix === null || $stock === null) {
                throw new ErreurMetier('Le prix et le stock doivent être des nombres');
            }
            $id = Produit::ajouterProduit((int) $this->entier('id_categorie', 0), $this->texte('nom'),
                $this->texte('description'), $prix, $stock, $this->texte('image_url'));
        } catch (ErreurMetier $e) {
            Session::memoriserSaisie($_POST);
            Session::flash('erreur', $e->getMessage());
            $this->rediriger('/admin/produits/nouveau');
        }
        Session::flash('succes', 'Produit ajouté au catalogue.');
        $this->rediriger("/admin/produits/{$id}");
    }

    public function fiche(int $id): void
    {
        $this->exigerAdmin();
        $produit = Produit::trouverAdmin($id);
        if ($produit === null) {
            $this->introuvable('Produit introuvable');
            return;
        }
        $this->afficher('admin/produit', [
            'titre'      => $produit->nom(),
            'produit'    => $produit,
            'categories' => Categorie::toutes(),
            'historique' => $produit->historique(),
        ]);
    }

    public function modifier(int $id): void
    {
        $this->verifierCsrf();
        $produit = $this->produit($id);
        $this->tenter(fn () => $produit->modifierFiche((int) $this->entier('id_categorie', 0), $this->texte('nom'),
            $this->texte('description'), $this->texte('image_url')), 'Fiche produit enregistrée.', "/admin/produits/{$id}");
    }

    public function prix(int $id): void
    {
        $this->verifierCsrf();
        $produit = $this->produit($id);
        $this->tenter(function () use ($produit) {
            $prix = $this->decimal('prix') ?? throw new ErreurMetier('Le prix doit être un nombre');
            $produit->modifierPrix($prix);
        }, "Prix modifié. L'ancien prix est conservé dans l'historique.", "/admin/produits/{$id}");
    }

    public function stock(int $id): void
    {
        $this->verifierCsrf();
        $produit = $this->produit($id);
        $this->tenter(fn () => $produit->reapprovisionnerProduit((int) $this->entier('quantite', 0), $this->texte('motif')),
            'Stock réapprovisionné.', "/admin/produits/{$id}");
    }

    public function activation(int $id): void
    {
        $this->verifierCsrf();
        $produit = $this->produit($id);
        $actif = !$produit->actif();
        $this->tenter(fn () => $produit->definirActif($actif),
            $actif ? 'Produit remis en vente.' : 'Produit retiré de la vente.', "/admin/produits/{$id}");
    }

    private function produit(int $id): Produit
    {
        $this->exigerAdmin();
        $produit = Produit::trouverAdmin($id);
        if ($produit === null) {
            $this->introuvable('Produit introuvable');
            exit;
        }
        return $produit;
    }
}
