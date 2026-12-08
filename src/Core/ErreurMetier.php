<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Erreur métier levée par la base (SIGNAL SQLSTATE '45000') ou par la
 * validation PHP. Son message est en français et peut être montré à
 * l'utilisateur, contrairement aux autres exceptions.
 */
final class ErreurMetier extends \RuntimeException
{
}
