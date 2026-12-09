<?php
declare(strict_types=1);

namespace App\Models;

enum StatutLivraison: string
{
    case EnPreparation = 'en_preparation';
    case Expediee      = 'expediee';
    case EnTransit     = 'en_transit';
    case Livree        = 'livree';

    public function libelle(): string
    {
        return match ($this) {
            self::EnPreparation => 'En préparation',
            self::Expediee      => 'Expédiée',
            self::EnTransit     => 'En transit',
            self::Livree        => 'Livrée',
        };
    }
}
