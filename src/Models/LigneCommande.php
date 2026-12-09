<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Ligne d'une commande. Le prix unitaire n'est pas stocké dans la ligne :
 * c'est le prix du produit à la date de la commande (fonction prixALaDate).
 */
final class LigneCommande extends Entite
{
    public function idProduit(): int { return (int) $this->ligne['id_produit']; }
    public function produit(): string { return (string) $this->ligne['produit']; }
    public function quantite(): int { return (int) $this->ligne['quantite']; }
    public function prixUnitaire(): float { return (float) $this->ligne['prix_unitaire']; }
    public function sousTotal(): float { return (float) $this->ligne['sous_total']; }
}
