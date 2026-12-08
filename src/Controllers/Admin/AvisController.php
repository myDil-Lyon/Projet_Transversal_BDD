<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Avis;

final class AvisController extends Controller
{
    public function index(): void
    {
        $this->exigerAdmin();
        $this->afficher('admin/avis', ['titre' => 'Avis clients', 'avis' => Avis::tous()]);
    }

    public function supprimer(int $idUtilisateur, int $idProduit): void
    {
        $this->verifierCsrf();
        $this->exigerAdmin();
        $this->tenter(fn () => Avis::supprimer($idUtilisateur, $idProduit), 'Avis supprimé.', '/admin/avis');
    }
}
