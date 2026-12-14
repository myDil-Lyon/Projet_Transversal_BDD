<?php
declare(strict_types=1);

namespace App\Models;

enum StatutPaiement: string
{
    case Accepte   = 'accepte';
    case Rembourse = 'rembourse';

    public function libelle(): string
    {
        return match ($this) {
            self::Accepte   => 'Accepté',
            self::Rembourse => 'Remboursé',
        };
    }
}
