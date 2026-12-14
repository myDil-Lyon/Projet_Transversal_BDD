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
    private const SEUIL_STOCK_FAIBLE = 10;

    public function index(): void
    {
        $this->exigerAdmin();
        $this->afficher('admin/produits', [
            'titre'    => 'Produits',
            'produits' => Produit::tousAdmin(),
            'alertes'  => Produit::alerteStockFaible(self::SEUIL_STOCK_FAIBLE),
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
            [$prix, $stock] = $this->prixEtStock();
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
        $produit = $this->produit($id);
        $this->afficher('admin/produit', [
            'titre'      => $produit->nom(),
            'produit'    => $produit,
            'categories' => Categorie::toutes(),
        ]);
    }

    public function modifier(int $id): void
    {
        $this->verifierCsrf();
        $produit = $this->produit($id);
        $this->tenter(function () use ($produit) {
            [$prix, $stock] = $this->prixEtStock();
            $produit->modifier((int) $this->entier('id_categorie', 0), $this->texte('nom'),
                $this->texte('description'), $this->texte('image_url'), $prix, $stock);
        }, 'Produit enregistré.', "/admin/produits/{$id}");
    }

    public function activation(int $id): void
    {
        $this->verifierCsrf();
        $produit = $this->produit($id);
        $actif = !$produit->actif();
        $this->tenter(fn () => $produit->definirActif($actif),
            $actif ? 'Produit remis en vente.' : 'Produit retiré de la vente.', "/admin/produits/{$id}");
    }

    public function validation(int $id): void
    {
        $this->verifierCsrf();
        $produit = $this->produit($id);
        $accepte = $this->texte('decision') === 'accepter';
        $this->tenter(fn () => $produit->valider($accepte, $this->texte('motif')),
            $accepte ? 'Produit accepté : il est en ligne.' : 'Produit refusé.', "/admin/produits/{$id}");
    }

    /** @return array{float, int} */
    private function prixEtStock(): array
    {
        $prix = $this->decimal('prix');
        $stock = $this->entier('stock');
        if ($prix === null || $stock === null) {
            throw new ErreurMetier('Le prix et le stock doivent être des nombres');
        }
        return [$prix, $stock];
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
