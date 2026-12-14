<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Commande;
use App\Models\Produit;
use App\Models\StatutCommande;

final class TableauDeBordController extends Controller
{
    public function index(): void
    {
        $this->exigerAdmin();
        $this->afficher('admin/tableau', [
            'titre'       => 'Administration',
            'indicateurs' => Commande::tableauDeBord(),
            'aExpedier'   => Commande::toutes(StatutCommande::Payee),
            'alertes'     => Produit::alerteStockFaible(10),
        ]);
    }
}
