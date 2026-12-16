<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\Setting;
use Illuminate\Support\Facades\Auth;

/**
 * Ce qu'une page publique dit d'un article : prix public TTC, ou mention « réservé aux professionnels », offre avec
 * abonnement (frais d'entrée et mensualité, en HT : réservée aux entreprises), disponibilité. Le prix pro HT n'est
 * donné qu'à un compte pro validé et connecté (espace pro), jamais à une page publique, sauf pour un article « vendu
 * aux entreprises » par la gestion (le pack de la borne) : son prix HT est public, toute entreprise au SIRET actif
 * l'achète. Article vendu par lot (conditionnement de la fiche) : prix à l'unité en plus.
 */
class Offre
{
    /**
     * Options d'une fiche à cocher avec une formule : connues de la gestion, disponibles, avec un prix (pro HT pour un
     * article vendu aux entreprises, sinon public).
     *
     * @return list<array{sku: string, titre: string, description: string, prix: string}>
     */
    public static function options(Produit $produit): array
    {
        $liste = [];
        foreach ($produit->optionsListe() as $o) {
            $offre = self::pour($produit, sku: $o['sku']);
            if ($offre['connu'] && $offre['disponible'] && ($prix = $offre['prix_pro'] ?: $offre['prix'])) {
                $liste[] = $o + ['prix' => $prix];
            }
        }

        return $liste;
    }

    /**
     * @return array{connu: bool, sku: string, prix_ttc: ?string, prix: ?string, prix_pro: ?string, pro: bool, entreprises: bool, mention_pro: ?string, unitaire: ?string, abonnement: ?array<string, mixed>, disponible: bool, stock: string, sous_reserve: bool}
     */
    public static function pour(Produit $produit, ?ClientBoutique $client = null, ?string $sku = null): array
    {
        $client ??= self::clientConnecte();
        $sku ??= $produit->sku;
        $article = CatalogueGestion::article($sku);
        if ($article === null) {
            return ['connu' => false, 'sku' => $sku, 'prix_ttc' => null, 'prix' => null, 'prix_pro' => null, 'pro' => false, 'entreprises' => false, 'mention_pro' => null, 'unitaire' => null, 'abonnement' => null, 'disponible' => false, 'stock' => 'Indisponible', 'sous_reserve' => false];
        }
        $ttc = filled($article['public_price_ttc'] ?? null) ? (string) $article['public_price_ttc'] : null;
        $abonnement = is_array($article['subscription'] ?? null) ? $article['subscription'] : null;
        $disponible = (int) ($article['available'] ?? 0) > 0;
        $entreprises = $ttc === null && $abonnement === null && ! empty($article['business_only']) && filled($article['pro_price_ht'] ?? null);
        $prixPro = $client?->estPro() && $abonnement === null && ! $entreprises && filled($article['pro_price_ht'] ?? null) ? self::euros((string) $article['pro_price_ht']).' HT' : null;
        $prix = match (true) {
            $entreprises => self::euros((string) $article['pro_price_ht']).' HT',
            $ttc !== null => self::euros($ttc).' TTC',
            default => null,
        };
        $lot = (int) $produit->conditionnement;
        $base = match (true) {
            $prixPro !== null => [(string) $article['pro_price_ht'], 'HT'],
            $entreprises => [(string) $article['pro_price_ht'], 'HT'],
            $ttc !== null => [$ttc, 'TTC'],
            default => null,
        };

        return [
            'connu' => true,
            'sku' => $sku,
            'prix_ttc' => $ttc,
            'prix' => $prix,
            'prix_pro' => $prixPro,
            'pro' => $ttc === null && ! $entreprises,
            'entreprises' => $entreprises,
            'mention_pro' => $ttc === null && $abonnement === null && $prixPro === null && ! $entreprises ? (string) Setting::get('boutique_mention_pro') : null,
            'unitaire' => $lot > 1 && $base !== null ? self::euros(number_format((float) $base[0] / $lot, 2, '.', '')).' '.$base[1].' l\'unité' : null,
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

    /** @return list<string> atouts de la boutique (réglage, une ligne par atout) : paiement, livraison, facture… */
    public static function atouts(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) Setting::get('boutique_atouts')) ?: []), 'filled'));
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
