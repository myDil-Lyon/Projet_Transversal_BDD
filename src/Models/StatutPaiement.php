<?php
declare(strict_types=1);

namespace App\Models;

enum StatutPaiement: string
{
    case EnAttente = 'en_attente';
    case Accepte   = 'accepte';
    case Refuse    = 'refuse';
    case Rembourse = 'rembourse';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Accepte   => 'Accepté',
            self::Refuse    => 'Refusé',
            self::Rembourse => 'Remboursé',
        };
    }
}
