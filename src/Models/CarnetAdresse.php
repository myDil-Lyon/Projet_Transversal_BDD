<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Classe d'association entre Utilisateur et Adresse (table utilisateurs_adresses) :
 * une adresse, plus le libellé et le statut « par défaut » propres au client.
 */
final class CarnetAdresse extends Adresse
{
    public function libelle(): string { return (string) $this->ligne['libelle']; }
    public function parDefaut(): bool { return (bool) $this->ligne['par_defaut']; }
}
