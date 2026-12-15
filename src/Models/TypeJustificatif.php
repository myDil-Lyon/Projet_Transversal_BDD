<?php
declare(strict_types=1);

namespace App\Models;

/** Pièces exigées d'un fournisseur avant l'examen de sa demande. */
enum TypeJustificatif: string
{
    case Kbis     = 'kbis';
    case Identite = 'identite';

    public function libelle(): string
    {
        return match ($this) {
            self::Kbis     => 'Extrait Kbis',
            self::Identite => "Pièce d'identité",
        };
    }
}
