<?php
declare(strict_types=1);

namespace App\Models;

enum StatutCommande: string
{
    case EnAttente = 'en_attente';
    case Payee     = 'payee';
    case Expediee  = 'expediee';
    case Livree    = 'livree';
    case Annulee   = 'annulee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente de paiement',
            self::Payee     => 'Payée',
            self::Expediee  => 'Expédiée',
            self::Livree    => 'Livrée',
            self::Annulee   => 'Annulée',
        };
    }

    /** Même règle que le trigger trg_commandes_before_update (RG14). */
    public function peutEtreAnnulee(): bool
    {
        return $this === self::EnAttente || $this === self::Payee;
    }
}
