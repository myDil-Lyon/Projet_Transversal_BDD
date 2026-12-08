<?php
declare(strict_types=1);

namespace App\Models;

enum MethodePaiement: string
{
    case Carte    = 'carte';
    case Paypal   = 'paypal';
    case Virement = 'virement';

    public function libelle(): string
    {
        return match ($this) {
            self::Carte    => 'Carte bancaire',
            self::Paypal   => 'PayPal',
            self::Virement => 'Virement',
        };
    }
}
