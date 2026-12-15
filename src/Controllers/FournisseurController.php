<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Core\Session;
use App\Models\Categorie;
use App\Models\Fournisseur;
use App\Models\Justificatif;
use App\Models\TypeJustificatif;
use App\Models\Produit;

/** Inscription et invitation des fournisseurs, puis gestion de leurs produits. */
final class FournisseurController extends Controller
{
    // ------------------------------------------------------------ inscription et invitation

    public function devenir(): void
    {
        if (Auth::estConnecte()) {
            $this->rediriger(Auth::accueil());
        }
        $this->afficher('fournisseur/devenir', ['titre' => 'Devenir fournisseur']);
    }

    public function inscrire(): void
    {
        $this->verifierCsrf();
        $this->tenter(function () {
            Fournisseur::inscrire($this->texte('nom'), $this->texte('prenom'), $this->texte('email'),
                $this->nouveauMotDePasse(), $this->texte('boutique'), $this->texte('justification'));
        }, 'Demande envoyée. Connectez-vous pour suivre la décision de l\'administrateur.',
            '/connexion', '/devenir-fournisseur');
    }

    public function invitation(): void
    {
        $this->afficher('fournisseur/invitation', ['titre' => 'Activer mon compte', 'jeton' => $this->parametre('jeton')]);
    }

    public function activer(): void
    {
        $this->verifierCsrf();
        $jeton = $this->texte('jeton');
        $this->tenter(function () use ($jeton) {
            Fournisseur::activerInvitation($jeton, $this->nouveauMotDePasse());
        }, 'Votre compte est activé. Vous pouvez vous connecter.',
            '/connexion', '/invitation?jeton=' . rawurlencode($jeton));
    }

    // ------------------------------------------------------------ espace fournisseur

    public function produits(): void
    {
        $id = $this->exigerFournisseur();
        $boutique = Fournisseur::maBoutique($id);
        $this->afficher('fournisseur/produits', [
            'titre'    => 'Ma boutique',
            'boutique' => $boutique,
            'produits' => Produit::deFournisseur($id),
            'manquants' => Justificatif::manquants(Justificatif::deFournisseur($id)),
        ]);
    }

    /** Dossier : les pièces justificatives déposées et celles qui manquent. */
    public function dossier(): void
    {
        $id = $this->exigerFournisseur();
        $pieces = Justificatif::deFournisseur($id);
        $this->afficher('fournisseur/dossier', [
            'titre' => 'Mon dossier', 'boutique' => Fournisseur::maBoutique($id),
            'pieces' => $pieces, 'manquants' => Justificatif::manquants($pieces),
        ]);
    }

    public function deposerPieces(): void
    {
        // un envoi plus gros que post_max_size arrive entièrement vide
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            Session::flash('erreur', 'Les fichiers sont trop volumineux (2 Mo au plus par pièce).');
            $this->rediriger('/fournisseur/dossier');
        }
        $this->verifierCsrf();
        $id = $this->exigerFournisseur();
        $this->tenter(function () use ($id) {
            $envoyes = 0;
            foreach (TypeJustificatif::cases() as $type) {
                $fichier = $_FILES['piece_' . $type->value] ?? null;
                if (!is_array($fichier) || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                Justificatif::deposer($id, $type, $fichier);
                $envoyes++;
            }
            if ($envoyes === 0) {
                throw new ErreurMetier('Choisissez au moins un fichier');
            }
        }, 'Pièces enregistrées.', '/fournisseur/dossier', '/fournisseur/dossier');
    }

    public function nouveau(): void
    {
        $this->exigerFournisseur();
        $this->afficher('fournisseur/produit', [
            'titre' => 'Nouveau produit', 'produit' => null, 'categories' => Categorie::toutes(),
        ]);
    }

    public function creer(): void
    {
        $this->verifierCsrf();
        $id = $this->exigerFournisseur();
        $this->tenter(function () use ($id) {
            [$prix, $stock] = $this->prixEtStock();
            Produit::ajouterPourFournisseur($id, (int) $this->entier('id_categorie', 0), $this->texte('nom'),
                $this->texte('description'), $prix, $stock, $this->texte('image_url'));
        }, 'Produit envoyé. Il sera en ligne après validation par l\'administrateur.',
            '/fournisseur', '/fournisseur/produits/nouveau');
    }

    public function fiche(int $idProduit): void
    {
        $id = $this->exigerFournisseur();
        foreach (Produit::deFournisseur($id) as $produit) {
            if ($produit->id() === $idProduit) {
                $this->afficher('fournisseur/produit', [
                    'titre' => $produit->nom(), 'produit' => $produit, 'categories' => Categorie::toutes(),
                ]);
                return;
            }
        }
        $this->introuvable('Produit introuvable');
    }

    public function modifier(int $idProduit): void
    {
        $this->verifierCsrf();
        $id = $this->exigerFournisseur();
        $this->tenter(function () use ($id, $idProduit) {
            [$prix, $stock] = $this->prixEtStock();
            Produit::modifierPourFournisseur($id, $idProduit, (int) $this->entier('id_categorie', 0),
                $this->texte('nom'), $this->texte('description'), $prix, $stock, $this->texte('image_url'));
        }, 'Produit enregistré.', '/fournisseur', "/fournisseur/produits/{$idProduit}");
    }

    private function nouveauMotDePasse(): string
    {
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
        if ($motDePasse !== ($_POST['mot_de_passe_confirmation'] ?? null)) {
            throw new ErreurMetier('Les deux mots de passe ne sont pas identiques');
        }
        return $motDePasse;
    }

    /** @return array{float, int} */
    private function prixEtStock(): array
    {
        $prix = $this->decimal('prix');
        $stock = $this->entier('stock');
        if ($prix === null || $stock === null || $prix < 0 || $prix > 99999999 || $stock < 0) {
            throw new ErreurMetier('Le prix et le stock doivent être des nombres positifs');
        }
        return [$prix, $stock];
    }
}
