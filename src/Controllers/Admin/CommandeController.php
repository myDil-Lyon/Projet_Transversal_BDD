<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\ErreurMetier;
use App\Core\Session;
use App\Models\Commande;
use App\Models\StatutCommande;

final class CommandeController extends Controller
{
    public function index(): void
    {
        $this->exigerAdmin();
        $statut = StatutCommande::tryFrom($this->parametre('statut'));
        $this->afficher('admin/commandes', [
            'titre'     => 'Commandes',
            'commandes' => Commande::toutes($statut),
            'statut'    => $statut,
            'statuts'   => StatutCommande::cases(),
        ]);
    }

    public function fiche(int $id): void
    {
        $this->exigerAdmin();
        $commande = Commande::trouver($id);
        if ($commande === null) {
            $this->introuvable('Commande introuvable');
            return;
        }
        $this->afficher('admin/commande', [
            'titre'    => "Commande n° {$id}",
            'commande' => $commande,
            'lignes'   => $commande->lignesAdmin(),
            'paiement' => $commande->paiement(),
        ]);
    }

    public function expedier(int $id): void
    {
        $this->verifierCsrf();
        $commande = $this->commande($id);
        $this->tenter(fn () => $commande->expedierCommande($this->texte('transporteur'), $this->texte('numero_suivi')),
            'Commande expédiée : la livraison est mise à jour.', "/admin/commandes/{$id}");
    }

    public function livrer(int $id): void
    {
        $this->verifierCsrf();
        $commande = $this->commande($id);
        $this->tenter(fn () => $commande->confirmerLivraison(), 'Livraison confirmée.', "/admin/commandes/{$id}");
    }

    /** Export CSV : les lignes viennent de la procédure exporterCommandesCSV. */
    public function export(): void
    {
        $this->exigerAdmin();
        try {
            $debut = new \DateTimeImmutable($this->parametre('debut') ?: 'first day of this month');
            $fin = new \DateTimeImmutable($this->parametre('fin') ?: 'today');
            $lignes = Commande::exporterCommandesCSV($debut, $fin);
        } catch (ErreurMetier | \Exception $e) {
            Session::flash('erreur', $e instanceof ErreurMetier ? $e->getMessage() : 'Dates invalides');
            $this->rediriger('/admin/commandes');
        }

        $nom = sprintf('commandes_%s_%s.csv', $debut->format('Ymd'), $fin->format('Ymd'));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nom . '"');
        echo "\xEF\xBB\xBF";   // BOM : accents corrects à l'ouverture dans Excel
        echo implode("\r\n", $lignes) . "\r\n";
    }

    private function commande(int $id): Commande
    {
        $this->exigerAdmin();
        $commande = Commande::trouver($id);
        if ($commande === null) {
            $this->introuvable('Commande introuvable');
            exit;
        }
        return $commande;
    }
}
