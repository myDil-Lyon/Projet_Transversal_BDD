<?php
declare(strict_types=1);

namespace App\Models;

enum Role: string
{
    case Admin  = 'admin';
    case Client = 'client';
    case Fournisseur = 'fournisseur';

    public function libelle(): string
    {
        return match ($this) {
            self::Admin       => 'Administrateur',
            self::Client      => 'Client',
            self::Fournisseur => 'Fournisseur',
        };
    }
}
