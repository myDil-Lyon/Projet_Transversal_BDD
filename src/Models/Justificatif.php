<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\ErreurMetier;

/**
 * Pièce justificative d'un fournisseur (Kbis, pièce d'identité).
 *
 * PHP contrôle le fichier avant l'envoi (taille, vrai format lu dans les premiers
 * octets, nom nettoyé) ; la base refait ses propres contrôles et calcule la taille
 * et l'empreinte SHA-256 : elle ne croit pas ce que PHP lui annonce.
 */
final class Justificatif extends Entite
{
    public const TAILLE_MAX = 2097152;   // 2 Mo, comme la contrainte de la table

    public function id(): int { return (int) $this->ligne['id_justificatif']; }
    public function type(): TypeJustificatif { return TypeJustificatif::from((string) $this->ligne['type']); }
    public function nomFichier(): string { return (string) $this->ligne['nom_fichier']; }
    public function typeMime(): string { return (string) $this->ligne['type_mime']; }
    public function taille(): int { return (int) $this->ligne['taille']; }
    public function empreinte(): string { return (string) $this->ligne['empreinte']; }
    public function dateDepot(): \DateTimeImmutable { return $this->date('date_depot'); }

    /** @return list<self> */
    public static function deFournisseur(int $idFournisseur): array
    {
        return self::depuisLignes(Database::appeler('mesJustificatifs', [$idFournisseur], Database::FOURNISSEUR));
    }

    /** Pour l'administrateur : toutes les pièces, rangées par fournisseur. @return array<int, list<self>> */
    public static function toutesParFournisseur(): array
    {
        $rangees = [];
        foreach (Database::lignes('SELECT * FROM v_justificatifs ORDER BY type', [], Database::ADMIN) as $ligne) {
            $rangees[(int) $ligne['id_fournisseur']][] = new self($ligne);
        }
        return $rangees;
    }

    /** Types encore absents du dossier. @param list<self> $deposees @return list<TypeJustificatif> */
    public static function manquants(array $deposees): array
    {
        $presents = array_map(static fn (self $j) => $j->type(), $deposees);
        return array_values(array_filter(TypeJustificatif::cases(), static fn ($t) => !in_array($t, $presents, true)));
    }

    /**
     * Dépose un fichier reçu par un formulaire (entrée de $_FILES). Remplace la pièce
     * précédente du même type.
     *
     * @param array{name?: string, tmp_name?: string, error?: int, size?: int} $fichier
     */
    public static function deposer(int $idFournisseur, TypeJustificatif $type, array $fichier): void
    {
        $erreur = (int) ($fichier['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($erreur === UPLOAD_ERR_INI_SIZE || $erreur === UPLOAD_ERR_FORM_SIZE) {
            throw new ErreurMetier("{$type->libelle()} : le fichier dépasse 2 Mo");
        }
        if ($erreur !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($fichier['tmp_name'] ?? ''))) {
            throw new ErreurMetier("{$type->libelle()} : l'envoi du fichier a échoué");
        }
        $contenu = (string) file_get_contents($fichier['tmp_name']);
        if ($contenu === '' || strlen($contenu) > self::TAILLE_MAX) {
            throw new ErreurMetier("{$type->libelle()} : le fichier doit faire entre 1 octet et 2 Mo");
        }
        Database::appeler('deposerJustificatif', [
            $idFournisseur,
            $type->value,
            self::nettoyerNom((string) ($fichier['name'] ?? '')),
            self::formatReel($contenu, $type),
            base64_encode($contenu),
        ], Database::FOURNISSEUR);
    }

    /**
     * Lecture par l'administrateur (la consultation est inscrite au journal d'audit).
     *
     * @return array{nom_fichier: string, type_mime: string, contenu: string}|null
     */
    public static function lire(int $id): ?array
    {
        try {
            return Database::appeler('lireJustificatif', [$id], Database::ADMIN)[0] ?? null;
        } catch (ErreurMetier) {
            return null;
        }
    }

    /** Le format se lit dans les premiers octets du fichier, jamais dans l'extension ni dans ce que déclare le navigateur. */
    private static function formatReel(string $contenu, TypeJustificatif $type): string
    {
        return match (true) {
            str_starts_with($contenu, '%PDF-')            => 'application/pdf',
            str_starts_with($contenu, "\x89PNG\r\n\x1a\n") => 'image/png',
            str_starts_with($contenu, "\xFF\xD8\xFF")      => 'image/jpeg',
            default => throw new ErreurMetier("{$type->libelle()} : seuls les PDF, PNG et JPEG sont acceptés"),
        };
    }

    private static function nettoyerNom(string $nom): string
    {
        $nom = basename(str_replace('\\', '/', $nom));
        $nom = preg_replace('/[^A-Za-z0-9._ -]+/', '_', $nom) ?? '';
        $nom = ltrim(trim($nom), '.');
        return $nom === '' ? 'piece' : mb_substr($nom, 0, 150);
    }
}
