<?php
declare(strict_types=1);

/**
 * Relance des fournisseurs dont le dossier est incomplet.
 *
 *   php scripts/relances.php [--delai=3]
 *
 * 1. la procédure à curseur relancerDossiersIncomplets() crée une notification pour chaque
 *    fournisseur à qui il manque une pièce (au plus une relance par délai) ;
 * 2. ce script envoie ensuite les notifications en attente par SMTP et note le résultat.
 *
 * Il se connecte avec le compte MySQL « app_notifications », qui ne peut rien faire d'autre.
 * À lancer chaque jour (cron). Sans SMTP_HOST, rien n'est envoyé : les messages restent en file.
 */

use App\Core\Config;
use App\Core\Courrier;
use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

$delai = 3;
foreach (array_slice($argv, 1) as $argument) {
    if (preg_match('/^--delai=(\d{1,3})$/', $argument, $m)) {
        $delai = (int) $m[1];
    } else {
        fwrite(STDERR, "Usage : php scripts/relances.php [--delai=JOURS]\n");
        exit(2);
    }
}

$role = Database::NOTIFICATIONS;
$creees = (int) (Database::appeler('relancerDossiersIncomplets', [$delai], $role)[0]['relances_creees'] ?? 0);
echo date('Y-m-d H:i:s') . " : {$creees} relance(s) créée(s) (délai {$delai} jour(s)).\n";

if ((string) Config::get('SMTP_HOST', '') === '') {
    echo "SMTP non configuré : les messages restent en attente d'envoi.\n";
    exit(0);
}

$lien = rtrim((string) Config::get('APP_URL', 'http://localhost:8080'), '/') . '/fournisseur/dossier';
$envoyes = $echecs = 0;
foreach (Database::appeler('notificationsAEnvoyer', [50], $role) as $n) {
    $ok = Courrier::envoyer((string) $n['email'], (string) $n['sujet'], $n['corps'] . "\nVotre dossier : {$lien}\n");
    Database::appeler('marquerNotification', [(int) $n['id_notification'], (int) $ok], $role);
    $ok ? $envoyes++ : $echecs++;
}
echo "{$envoyes} e-mail(s) envoyé(s), {$echecs} échec(s).\n";
exit($echecs > 0 ? 1 : 0);
