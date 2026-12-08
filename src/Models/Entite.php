<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Classe mère des objets métier. Un objet est construit à partir d'une ligne
 * renvoyée par MySQL (vue ou procédure) ; il est en lecture seule.
 *
 * Les getters typés sont l'interface normale. L'accès par tableau
 * ($categorie['nom']) reste possible en lecture pour les gabarits.
 */
abstract class Entite implements \ArrayAccess
{
    /** @param array<string, mixed> $ligne */
    final public function __construct(protected readonly array $ligne)
    {
    }

    /**
     * @param list<array<string, mixed>> $lignes
     * @return list<static>
     */
    public static function depuisLignes(array $lignes): array
    {
        return array_map(static fn (array $l) => new static($l), $lignes);
    }

    public static function depuisLigne(?array $ligne): ?static
    {
        return $ligne === null ? null : new static($ligne);
    }

    public function offsetExists(mixed $cle): bool
    {
        return array_key_exists($cle, $this->ligne);
    }

    public function offsetGet(mixed $cle): mixed
    {
        return $this->ligne[$cle] ?? null;
    }

    public function offsetSet(mixed $cle, mixed $valeur): void
    {
        throw new \LogicException('Objet en lecture seule : passer par ses méthodes métier.');
    }

    public function offsetUnset(mixed $cle): void
    {
        throw new \LogicException('Objet en lecture seule.');
    }

    protected function date(string $cle): ?\DateTimeImmutable
    {
        $v = $this->ligne[$cle] ?? null;
        return $v === null ? null : new \DateTimeImmutable((string) $v);
    }
}
