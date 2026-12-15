<?php
declare(strict_types=1);

// Fonctions utilisées dans les gabarits (views/).

/** Échappement HTML (protection XSS) : à utiliser pour TOUTE donnée affichée. */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

/** 1299.9 => « 1 299,90 € » */
function euros(float|int|string|null $montant): string
{
    return number_format((float) $montant, 2, ',', "\u{202F}") . "\u{00A0}€";
}

/** Date au format français ; $heure = true pour ajouter l'heure. */
function date_fr(DateTimeInterface|string|null $date, bool $heure = false): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $d = $date instanceof DateTimeInterface ? $date : new DateTimeImmutable($date);
    return $d->format($heure ? 'd/m/Y à H\hi' : 'd/m/Y');
}

/** Adresse d'un fichier de public/ avec sa date de modification : le navigateur le garde en cache jusqu'à sa modification. */
function asset(string $chemin): string
{
    $fichier = dirname(__DIR__) . '/public' . $chemin;
    return $chemin . (is_file($fichier) ? '?v=' . filemtime($fichier) : '');
}

/** Champ caché du jeton CSRF, à mettre dans chaque formulaire POST. */
function champ_csrf(): string
{
    return App\Core\Csrf::champ();
}

/** Valeur saisie précédemment (renvoyée après une erreur de formulaire). */
function ancien(array $saisie, string $champ, string $defaut = ''): string
{
    $v = $saisie[$champ] ?? $defaut;
    return e(is_string($v) ? $v : $defaut);
}

/** Attribut aria-current pour le lien de la page en cours (menus). $exact = false : tout ce qui commence par $chemin. */
function page_active(string $chemin, bool $exact = false): string
{
    $courant = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $actif = $exact ? $courant === $chemin : ($courant === $chemin || str_starts_with($courant, $chemin . '/'));
    return $actif ? ' aria-current="page"' : '';
}

/** « 1 produit », « 3 produits ». */
function pluriel(int $n, string $mot): string
{
    return $n . ' ' . $mot . ($n > 1 ? 's' : '');
}
