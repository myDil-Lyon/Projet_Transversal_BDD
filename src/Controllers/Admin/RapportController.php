<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Models\Commande;
use App\Models\Produit;

/** Rapports issus des procédures à curseurs. */
final class RapportController extends Controller
{
    public function index(): void
    {
        $this->exigerAdmin();
        $seuil = max(1, (int) ($this->parametre('seuil') ?: 10));
        $annee = (int) ($this->parametre('annee') ?: date('Y'));
        $mois = (int) ($this->parametre('mois') ?: date('n'));
        $erreur = null;
        $ventes = [];
        try {
            $ventes = Commande::rapportVentesMensuel($annee, $mois);
        } catch (ErreurMetier $e) {
            $erreur = $e->getMessage();
        }
        $this->afficher('admin/rapports', [
            'titre'   => 'Rapports',
            'seuil'   => $seuil,
            'alertes' => Produit::alerteStockFaible($seuil),
            'annee'   => $annee,
            'mois'    => $mois,
            'ventes'  => $ventes,
            'erreur'  => $erreur,
        ]);
    }
}
