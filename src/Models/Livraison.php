<?php
declare(strict_types=1);

namespace App\Models;

/** Suivi de livraison d'une commande (colonnes de la vue v_commandes). */
final class Livraison extends Entite
{
    public function statut(): ?StatutLivraison
    {
        return StatutLivraison::tryFrom((string) ($this->ligne['statut_livraison'] ?? ''));
    }

    public function transporteur(): ?string { return $this->ligne['transporteur'] ?? null; }
    public function numeroSuivi(): ?string { return $this->ligne['numero_suivi'] ?? null; }
}
