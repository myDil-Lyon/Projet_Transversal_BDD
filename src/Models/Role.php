<?php
declare(strict_types=1);

namespace App\Models;

enum Role: string
{
    case Admin  = 'admin';
    case Client = 'client';

    public function libelle(): string
    {
        return $this === self::Admin ? 'Administrateur' : 'Client';
    }
}
