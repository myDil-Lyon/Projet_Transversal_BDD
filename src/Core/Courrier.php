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

    /**
     * Message MIME : une version texte (secours) et une version HTML avec le logo
     * intégré au message (les messageries n'affichent pas les SVG ni les images distantes).
     */
    private static function message(string $de, string $a, string $sujet, string $texte): string
    {
        $limite = 'comptoir-' . bin2hex(random_bytes(8));
        $logo = @file_get_contents(dirname(__DIR__, 2) . '/public/img/logo-mail.png');
        $entetes = [
            'Date: ' . date(DATE_RFC2822),
            "From: Comptoir <{$de}>",
            "To: <{$a}>",
            'Subject: =?UTF-8?B?' . base64_encode($sujet) . '?=',
            'MIME-Version: 1.0',
            "Content-Type: multipart/related; boundary=\"{$limite}\"",
        ];
        $corps = "--{$limite}\r\n" . self::alternative($texte, $logo !== false);
        $fin = '';
        if ($logo !== false) {
            $fin = "--{$limite}\r\nContent-Type: image/png; name=\"logo.png\"\r\nContent-Transfer-Encoding: base64\r\n"
                . "Content-ID: <logo@comptoir>\r\nContent-Disposition: inline; filename=\"logo.png\"\r\n\r\n"
                . chunk_split(base64_encode($logo));
        }
        return implode("\r\n", $entetes) . "\r\n\r\n" . $corps . $fin . "--{$limite}--\r\n";
    }

    private static function alternative(string $texte, bool $avecLogo): string
    {
        $limite = 'alt-' . bin2hex(random_bytes(8));
        return "Content-Type: multipart/alternative; boundary=\"{$limite}\"\r\n\r\n"
            . "--{$limite}\r\n" . self::partie('text/plain; charset=UTF-8', $texte)
            . "--{$limite}\r\n" . self::partie('text/html; charset=UTF-8', self::html($texte, $avecLogo))
            . "--{$limite}--\r\n";
    }

    private static function partie(string $type, string $contenu): string
    {
        return "Content-Type: {$type}\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($contenu));
    }

    /** Le texte est échappé, puis les adresses web deviennent des liens. */
    private static function html(string $texte, bool $avecLogo): string
    {
        $corps = htmlspecialchars($texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $corps = preg_replace('~(https?://[^\s<]+)~', '<a href="$1" style="color:#1d4ed8">$1</a>', $corps) ?? $corps;
        $logo = $avecLogo
            ? '<img src="cid:logo@comptoir" alt="Comptoir" width="190" height="49" style="display:block;border:0">'
            : '<strong style="font-size:22px;color:#0f1f4d">Comptoir</strong>';
        return '<!DOCTYPE html><html lang="fr"><body style="margin:0;padding:24px;background:#edf3fd;font-family:Arial,Helvetica,sans-serif;color:#14213d">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">'
            . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:10px;border:1px solid #cfdcf2">'
            . '<tr><td style="padding:22px 28px;border-bottom:1px solid #cfdcf2">' . $logo . '</td></tr>'
            . '<tr><td style="padding:26px 28px;font-size:15px;line-height:1.6">' . nl2br($corps, false) . '</td></tr>'
            . '<tr><td style="padding:16px 28px;background:#e6eefb;border-radius:0 0 10px 10px;font-size:12px;color:#54627b">'
            . 'Comptoir · message automatique, merci de ne pas y répondre.</td></tr>'
            . '</table></td></tr></table></body></html>';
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
