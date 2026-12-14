<?php
declare(strict_types=1);

namespace App\Models;

enum StatutLivraison: string
{
    case EnPreparation = 'en_preparation';
    case Expediee      = 'expediee';
    case Livree        = 'livree';
    case Annulee       = 'annulee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnPreparation => 'En préparation',
            self::Expediee      => 'Expédiée',
            self::Livree        => 'Livrée',
            self::Annulee       => 'Annulée',
        };
    }
}
