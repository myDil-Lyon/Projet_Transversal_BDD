<?php
declare(strict_types=1);

namespace App\Models;

class Adresse extends Entite
{
    public function id(): int { return (int) $this->ligne['id_adresse']; }
    public function rue(): string { return (string) $this->ligne['rue']; }
    public function codePostal(): string { return (string) $this->ligne['code_postal']; }
    public function ville(): string { return (string) $this->ligne['ville']; }
    public function pays(): string { return (string) $this->ligne['pays']; }

    public function enLigne(): string
    {
        return sprintf('%s, %s %s, %s', $this->rue(), $this->codePostal(), $this->ville(), $this->pays());
    }
}
