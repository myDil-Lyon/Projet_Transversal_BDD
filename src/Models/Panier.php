<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Panier reçu du navigateur au moment de commander.
 *
 * Le panier est stocké côté navigateur (localStorage) : rien n'est écrit en
 * base avant la commande. Le serveur ne fait confiance qu'aux identifiants et
 * aux quantités ; le nom et le prix sont relus dans le catalogue.
 */
final class Panier
{
    private const MAX_LIGNES = 50;
    private const MAX_QUANTITE = 99;

    /** @param array<int, int> $quantites id_produit => quantité */
    private function __construct(private array $quantites)
    {
    }

    /** Format attendu : [{"id_produit": 3, "quantite": 2}, …] (celui de la procédure passerCommande). */
    public static function depuisJson(string $json): self
    {
        $donnees = json_decode($json, true);
        $quantites = [];
        // hors limites, le panier entier est refusé : retirer une ligne sans le
        // dire ferait passer une commande différente de celle du client
        if (is_array($donnees) && count($donnees) <= self::MAX_LIGNES) {
            foreach ($donnees as $ligne) {
                $id = filter_var($ligne['id_produit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $qte = filter_var($ligne['quantite'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_QUANTITE]]);
                if (!$id || !$qte || ($quantites[$id] ?? 0) + $qte > self::MAX_QUANTITE) {
                    return new self([]);
                }
                $quantites[$id] = ($quantites[$id] ?? 0) + $qte;
            }
        }
        return new self($quantites);
    }

    public function nombreLignes(): int
    {
        return count($this->quantites);
    }

    /** Panier limité aux produits encore en vente (les autres sont retirés). */
    public function disponible(): self
    {
        $produits = Produit::trouverPlusieurs(array_keys($this->quantites));
        return new self(array_intersect_key($this->quantites, $produits));
    }

    public function estVide(): bool
    {
        return $this->quantites === [];
    }

    public function versJson(): string
    {
        $lignes = [];
        foreach ($this->quantites as $id => $qte) {
            $lignes[] = ['id_produit' => $id, 'quantite' => $qte];
        }
        return json_encode($lignes, JSON_THROW_ON_ERROR);
    }

    /**
     * Lignes détaillées avec le produit du catalogue. Les produits retirés de la
     * vente disparaissent du panier.
     *
     * @return list<array{produit: Produit, quantite: int, sous_total: float}>
     */
    public function lignes(): array
    {
        $produits = Produit::trouverPlusieurs(array_keys($this->quantites));
        $lignes = [];
        foreach ($this->quantites as $id => $qte) {
            if (isset($produits[$id])) {
                $lignes[] = ['produit' => $produits[$id], 'quantite' => $qte, 'sous_total' => $produits[$id]->prix() * $qte];
            }
        }
        return $lignes;
    }

    public function total(): float
    {
        return array_sum(array_column($this->lignes(), 'sous_total'));
    }
}
