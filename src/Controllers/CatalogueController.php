<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Catalogue;

final class CatalogueController
{
    public function accueil(): void
    {
        View::afficher('catalogue/accueil', [
            'titre'      => 'Accueil',
            'categories' => Catalogue::categories(),
        ]);
    }

    public function categorie(int $id): void
    {
        $categorie = Catalogue::categorie($id);
        if ($categorie === null) {
            http_response_code(404);
            View::afficher('erreurs/404', ['titre' => 'Catégorie introuvable']);
            return;
        }

        View::afficher('catalogue/categorie', [
            'titre'     => $categorie['nom'],
            'categorie' => $categorie,
            'produits'  => Catalogue::produitsParCategorie($id),
        ]);
    }
}
