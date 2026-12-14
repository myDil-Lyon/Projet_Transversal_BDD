<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Envoi d'e-mails en SMTP, sans bibliothèque externe.
 *
 * Réglages lus dans l'environnement : SMTP_HOST, SMTP_PORT, SMTP_SECURE
 * ('tls' = STARTTLS, 'ssl', ou vide), SMTP_USER, SMTP_PASSWORD, MAIL_FROM.
 * Sans SMTP_HOST, rien n'est envoyé et envoyer() renvoie false : l'appelant
 * propose alors de transmettre le message à la main.
 */
final class Courrier
{
    public static function envoyer(string $destinataire, string $sujet, string $texte): bool
    {
        $hote = (string) Config::get('SMTP_HOST', '');
        $expediteur = (string) Config::get('MAIL_FROM', 'ne-pas-repondre@comptoir.test');
        // une adresse invalide pourrait injecter des commandes SMTP
        if ($hote === '' || !filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            self::dialoguer($hote, $expediteur, $destinataire, self::message($expediteur, $destinataire, $sujet, $texte));
            return true;
        } catch (\RuntimeException $e) {
            error_log('Courrier non envoyé : ' . $e->getMessage());
            return false;
        }
    }

    private static function message(string $de, string $a, string $sujet, string $texte): string
    {
        $entetes = [
            'Date: ' . date(DATE_RFC2822),
            "From: Comptoir <{$de}>",
            "To: <{$a}>",
            'Subject: =?UTF-8?B?' . base64_encode($sujet) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        return implode("\r\n", $entetes) . "\r\n\r\n" . chunk_split(base64_encode($texte));
    }

    private static function dialoguer(string $hote, string $de, string $a, string $message): void
    {
        $securite = (string) Config::get('SMTP_SECURE', '');
        $port = (int) Config::get('SMTP_PORT', '25');
        $flux = @stream_socket_client(($securite === 'ssl' ? 'ssl://' : 'tcp://') . "{$hote}:{$port}", $no, $erreur, 10);
        if (!$flux) {
            throw new \RuntimeException("connexion impossible ({$erreur})");
        }
        stream_set_timeout($flux, 10);

        try {
            self::attendre($flux, 220);
            self::commande($flux, 'EHLO comptoir', 250);
            if ($securite === 'tls') {
                self::commande($flux, 'STARTTLS', 220);
                if (!@stream_socket_enable_crypto($flux, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('chiffrement TLS refusé');
                }
                self::commande($flux, 'EHLO comptoir', 250);
            }
            $utilisateur = (string) Config::get('SMTP_USER', '');
            if ($utilisateur !== '') {
                self::commande($flux, 'AUTH LOGIN', 334);
                self::commande($flux, base64_encode($utilisateur), 334);
                self::commande($flux, base64_encode((string) Config::get('SMTP_PASSWORD', '')), 235);
            }
            self::commande($flux, "MAIL FROM:<{$de}>", 250);
            self::commande($flux, "RCPT TO:<{$a}>", 250);
            self::commande($flux, 'DATA', 354);
            self::commande($flux, $message . "\r\n.", 250);
            fwrite($flux, "QUIT\r\n");
        } finally {
            fclose($flux);
        }
    }

    private static function commande($flux, string $ligne, int $attendu): void
    {
        fwrite($flux, $ligne . "\r\n");
        self::attendre($flux, $attendu);
    }

    /** Lit la réponse du serveur (éventuellement sur plusieurs lignes) et vérifie son code. */
    private static function attendre($flux, int $attendu): void
    {
        do {
            $reponse = fgets($flux, 1024);
            if ($reponse === false) {
                throw new \RuntimeException('le serveur ne répond pas');
            }
        } while (isset($reponse[3]) && $reponse[3] === '-');

        if ((int) substr($reponse, 0, 3) !== $attendu) {
            throw new \RuntimeException('réponse inattendue : ' . trim($reponse));
        }
    }
}
