<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Acteur « Prestataire de paiement » du diagramme de cas d'utilisation, simulé.
 *
 * Dans un vrai site, le numéro de carte est saisi dans un formulaire du
 * prestataire (Stripe, PayPal…) et n'arrive JAMAIS sur notre serveur : on
 * reçoit seulement un jeton et les 4 derniers chiffres (RG16, norme PCI-DSS).
 * Cette classe imite cette réponse pour la démonstration.
 */
final class PrestatairePaiementSimule
{
    /** Carte de test toujours acceptée, comme chez les vrais prestataires. */
    private const CARTE_TEST_4_DERNIERS = '4242';

    /** @return array{jeton: string, carte_4_derniers: ?string} */
    public static function autoriser(MethodePaiement $methode, float $montant): array
    {
        $prefixe = match ($methode) {
            MethodePaiement::Carte    => 'tok_',
            MethodePaiement::Paypal   => 'pp_',
            MethodePaiement::Virement => 'vir_',
        };
        return [
            'jeton'            => $prefixe . 'sim_' . bin2hex(random_bytes(12)),
            'carte_4_derniers' => $methode === MethodePaiement::Carte ? self::CARTE_TEST_4_DERNIERS : null,
        ];
    }
}
