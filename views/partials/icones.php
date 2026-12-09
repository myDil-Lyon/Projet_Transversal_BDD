<?php
/**
 * Icônes SVG du site (trait 1,8 px, 24 × 24) et style visuel de chaque catégorie.
 * Inclus avec require_once par les vues qui en ont besoin.
 */

if (!function_exists('icone')) {
    function icone(string $nom, string $classe = 'icone'): string
    {
        static $traces = [
            'telephone' => '<rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/>',
            'ordinateur' => '<rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 19h20"/>',
            'casque' => '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
            'lave_linge' => '<rect x="5" y="3" width="14" height="18" rx="2"/><circle cx="12" cy="13" r="4"/><path d="M8 6.5h2M14 6.5h2"/>',
            'canape' => '<path d="M5 10V8a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2"/><path d="M3 18v-5a2 2 0 0 1 4 0v1h10v-1a2 2 0 0 1 4 0v5z"/><path d="M6 18v2M18 18v2"/>',
            'chemise' => '<path d="M8 3 4 6l2 4 2-1v12h8V9l2 1 2-4-4-3a4 4 0 0 1-8 0z"/>',
            'robe' => '<path d="M9.5 2h5L13 8l4.5 13h-11L11 8z"/><path d="M10 8h4"/>',
            'ballon' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
            'eclat' => '<path d="M11 3l1.8 5.2L18 10l-5.2 1.8L11 17l-1.8-5.2L4 10l5.2-1.8z"/><path d="M19 14l.8 2.2L22 17l-2.2.8L19 20l-.8-2.2L16 17l2.2-.8z"/>',
            'livre' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21a2 2 0 0 1 2-2h13v2"/>',
            'panier' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 2-1.5L21 8H6"/>',
            'compte' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'recherche' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'bouclier' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
            'boite' => '<path d="M3 7l9-4 9 4-9 4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>',
            'camion' => '<path d="M3 6h11v10H3z"/><path d="M14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
            'fleche_gauche' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'fleche_droite' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'boussole' => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
        ];
        $trace = $traces[$nom] ?? $traces['boite'];
        return '<svg class="' . e($classe) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
             . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
             . $trace . '</svg>';
    }

    /**
     * URL de la photo d'un produit, ou null s'il n'en a pas.
     * Priorité : colonne image_url, puis public/img/produits/{id}.(jpg|jpeg|webp|png).
     */
    function image_produit(array $produit): ?string
    {
        $url = trim((string) ($produit['image_url'] ?? ''));
        if ($url !== '' && preg_match('#^(/|https://)#', $url)) {
            return $url;
        }
        $id = (int) ($produit['id_produit'] ?? 0);
        $dossier = dirname(__DIR__, 2) . '/public/img/produits/';
        foreach (['jpg', 'jpeg', 'webp', 'png'] as $ext) {
            if (is_file("{$dossier}{$id}.{$ext}")) {
                return "/img/produits/{$id}.{$ext}?v=" . filemtime("{$dossier}{$id}.{$ext}");
            }
        }
        return null;
    }

    /** Icône et teinte associées à une catégorie (par identifiant). */
    function style_categorie(int $id): array
    {
        $styles = [
            1 => 'telephone', 2 => 'ordinateur', 3 => 'casque', 4 => 'lave_linge', 5 => 'canape',
            6 => 'chemise', 7 => 'robe', 8 => 'ballon', 9 => 'eclat', 10 => 'livre',
        ];
        return ['icone' => $styles[$id] ?? 'boite', 'teinte' => 't' . ((($id - 1) % 10) + 1)];
    }
}
