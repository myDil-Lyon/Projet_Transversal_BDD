<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class HistoriqueProduit extends Entite
{
    public function type(): TypeModification { return TypeModification::from((string) $this->ligne['type_modification']); }
    public function ancienneValeur(): float { return (float) $this->ligne['ancienne_valeur']; }
    public function nouvelleValeur(): float { return (float) $this->ligne['nouvelle_valeur']; }
    public function motif(): string { return (string) $this->ligne['motif']; }
    public function dateModification(): \DateTimeImmutable { return $this->date('date_modification'); }

    /** @return list<self> du plus récent au plus ancien */
    public static function pourProduit(int $idProduit): array
    {
        return self::depuisLignes(Database::lignes(
            'SELECT type_modification, ancienne_valeur, nouvelle_valeur, motif, date_modification
               FROM historique_produits WHERE id_produit = ?
              ORDER BY date_modification DESC, id_historique DESC LIMIT 200', [$idProduit], Database::ADMIN));
    }
}
