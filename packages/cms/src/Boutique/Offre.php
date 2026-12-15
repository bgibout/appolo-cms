<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\Setting;

/**
 * Ce qu'une page publique dit d'un article : prix public TTC, ou mention « réservé aux professionnels », offre avec
 * abonnement (frais d'entrée et mensualité, en HT : réservée aux entreprises), disponibilité. Jamais le prix pro.
 */
class Offre
{
    /**
     * @return array{connu: bool, prix_ttc: ?string, prix: ?string, pro: bool, mention_pro: ?string, abonnement: ?array<string, mixed>, disponible: bool, stock: string, sous_reserve: bool}
     */
    public static function pour(Produit $produit): array
    {
        $article = $produit->article();
        if ($article === null) {
            return ['connu' => false, 'prix_ttc' => null, 'prix' => null, 'pro' => false, 'mention_pro' => null, 'abonnement' => null, 'disponible' => false, 'stock' => 'Indisponible', 'sous_reserve' => false];
        }
        $ttc = filled($article['public_price_ttc'] ?? null) ? (string) $article['public_price_ttc'] : null;
        $abonnement = is_array($article['subscription'] ?? null) ? $article['subscription'] : null;
        $disponible = (int) ($article['available'] ?? 0) > 0;

        return [
            'connu' => true,
            'prix_ttc' => $ttc,
            'prix' => $ttc !== null ? self::euros($ttc).' TTC' : null,
            'pro' => $ttc === null,
            'mention_pro' => $ttc === null && $abonnement === null ? (string) Setting::get('boutique_mention_pro') : null,
            'abonnement' => $abonnement === null ? null : [
                'libelle' => (string) ($abonnement['label'] ?? 'Abonnement'),
                'entree' => self::euros((string) $abonnement['setup_ht']).' HT',
                'mensualite' => self::euros((string) $abonnement['monthly_ht']).' HT',
                'mensualite_ttc' => self::euros((string) ($abonnement['monthly_ttc'] ?? '0')).' TTC',
                'engagement' => (int) ($abonnement['term_months'] ?? 0),
            ],
            'disponible' => $disponible,
            'stock' => $disponible ? 'En stock' : 'Bientôt disponible',
            'sous_reserve' => ! CatalogueGestion::aJour(),
        ];
    }

    /** « 1 399,00 € » → « 1 399 € », « 29,9 » → « 29,90 € », espaces insécables. */
    public static function euros(string $montant): string
    {
        $valeur = (float) $montant;
        $decimales = fmod($valeur, 1.0) === 0.0 ? 0 : 2;

        return number_format($valeur, $decimales, ',', "\u{202F}")."\u{00A0}€";
    }
}
