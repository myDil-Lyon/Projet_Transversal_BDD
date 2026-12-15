<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Justificatif;

/** L'administrateur ouvre une pièce justificative (chaque ouverture est journalisée par la base). */
final class JustificatifController extends Controller
{
    public function afficherPiece(int $id): void
    {
        $this->exigerAdmin();
        $piece = Justificatif::lire($id);
        if ($piece === null) {
            $this->introuvable('Pièce introuvable');
            return;
        }
        $mime = (string) $piece['type_mime'];
        $nom = rawurlencode((string) $piece['nom_fichier']);
        // le fichier vient d'un tiers : il ne doit jamais être interprété comme une page du site
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cache-Control: private, no-store');
        header('Content-Disposition: ' . ($mime === 'application/pdf' ? 'attachment' : 'inline') . "; filename*=UTF-8''{$nom}");
        header('Content-Length: ' . strlen((string) $piece['contenu']));
        echo $piece['contenu'];
    }
}
