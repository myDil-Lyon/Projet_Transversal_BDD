<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Categorie;

final class CategorieController extends Controller
{
    public function index(): void
    {
        $this->exigerAdmin();
        $this->afficher('admin/categories', ['titre' => 'Catégories', 'categories' => Categorie::toutes()]);
    }

    public function creer(): void
    {
        $this->verifierCsrf();
        $this->exigerAdmin();
        $this->tenter(fn () => Categorie::creer($this->texte('nom'), $this->texte('description')),
            'Catégorie créée.', '/admin/categories');
    }

    public function modifier(int $id): void
    {
        $this->verifierCsrf();
        $this->exigerAdmin();
        $categorie = Categorie::trouver($id);
        if ($categorie === null) {
            $this->introuvable('Catégorie introuvable');
            return;
        }
        $this->tenter(fn () => $categorie->modifier($this->texte('nom'), $this->texte('description')),
            'Catégorie modifiée.', '/admin/categories');
    }
}
