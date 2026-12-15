<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\Setting;
use Illuminate\Support\Facades\Auth;

/**
 * Ce qu'une page publique dit d'un article : prix public TTC, ou mention « réservé aux professionnels », offre avec
 * abonnement (frais d'entrée et mensualité, en HT : réservée aux entreprises), disponibilité. Le prix pro HT n'est
 * donné qu'à un compte pro validé et connecté (espace pro), jamais à une page publique.
 */
class Offre
{
    /**
     * @return array{connu: bool, prix_ttc: ?string, prix: ?string, prix_pro: ?string, pro: bool, mention_pro: ?string, abonnement: ?array<string, mixed>, disponible: bool, stock: string, sous_reserve: bool}
     */
    public static function pour(Produit $produit, ?ClientBoutique $client = null): array
    {
        $client ??= self::clientConnecte();
        $article = $produit->article();
        if ($article === null) {
            return ['connu' => false, 'prix_ttc' => null, 'prix' => null, 'prix_pro' => null, 'pro' => false, 'mention_pro' => null, 'abonnement' => null, 'disponible' => false, 'stock' => 'Indisponible', 'sous_reserve' => false];
        }
        $ttc = filled($article['public_price_ttc'] ?? null) ? (string) $article['public_price_ttc'] : null;
        $abonnement = is_array($article['subscription'] ?? null) ? $article['subscription'] : null;
        $disponible = (int) ($article['available'] ?? 0) > 0;
        $prixPro = $client?->estPro() && $abonnement === null && filled($article['pro_price_ht'] ?? null) ? self::euros((string) $article['pro_price_ht']).' HT' : null;

        return [
            'connu' => true,
            'prix_ttc' => $ttc,
            'prix' => $ttc !== null ? self::euros($ttc).' TTC' : null,
            'prix_pro' => $prixPro,
            'pro' => $ttc === null,
            'mention_pro' => $ttc === null && $abonnement === null && $prixPro === null ? (string) Setting::get('boutique_mention_pro') : null,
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

    /** Compte pro connecté sur cette page (garde de l'espace pro), seulement si le module est activé. */
    public static function clientConnecte(): ?ClientBoutique
    {
        if (! Produit::active()) {
            return null;
        }
        $client = Auth::guard('boutique')->user();

        return $client instanceof ClientBoutique ? $client : null;
    }

    /** « 1 399,00 € » → « 1 399 € », « 29,9 » → « 29,90 € », espaces insécables. */
    public static function euros(string $montant): string
    {
        $valeur = (float) $montant;
        $decimales = fmod($valeur, 1.0) === 0.0 ? 0 : 2;

        return number_format($valeur, $decimales, ',', "\u{202F}")."\u{00A0}€";
    }
}
