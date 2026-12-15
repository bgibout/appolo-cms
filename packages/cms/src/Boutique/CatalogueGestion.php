<?php

namespace Appolo\Cms\Boutique;

use Appolo\Cms\Support\Integrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Articles en vente dans APPOLO Gestion (GET /api/v1/boutique/catalogue) : prix, stock, offres avec abonnement.
 * La gestion fait foi ; le site garde la réponse cinq minutes, et la dernière bonne réponse en secours si la gestion
 * ne répond pas (prix affichés « sous réserve » tant qu'ils viennent du secours). Les prix pros ne sortent jamais d'ici
 * vers une page publique.
 */
class CatalogueGestion
{
    private const CACHE = 'boutique.catalogue';

    private const SECOURS = 'boutique.catalogue.secours';

    private const MINUTES = 5;

    /** @var array{articles: array<string, array<string, mixed>>, frais: bool}|null */
    private static ?array $memoire = null;

    public static function configure(): bool
    {
        return Integrations::boutiqueUrl() !== null && Integrations::boutiqueJeton() !== null;
    }

    /** @return array<string, array<string, mixed>> articles en vente, par code */
    public static function articles(): array
    {
        return self::charger()['articles'];
    }

    /** @return array<string, mixed>|null article de la gestion, null s'il n'est pas (ou plus) en vente */
    public static function article(?string $sku): ?array
    {
        return $sku === null ? null : (self::articles()[$sku] ?? null);
    }

    /** Le catalogue vient de la gestion à l'instant (pas du secours). */
    public static function aJour(): bool
    {
        return self::charger()['frais'];
    }

    /** Le site connaît le catalogue (à jour ou en secours) : sinon on ne peut rien dire des articles. */
    public static function connu(): bool
    {
        return self::charger()['frais'] || Cache::has(self::SECOURS);
    }

    /** Oublie la copie : le prochain affichage relit la gestion (enregistrement d'un produit, test de la liaison). */
    public static function oublier(): void
    {
        Cache::forget(self::CACHE);
        self::$memoire = null;
    }

    /**
     * Appel direct, sans copie : pour « Tester la liaison ».
     *
     * @return array{ok: bool, message: string, nombre?: int}
     */
    public static function tester(?string $url = null, ?string $jeton = null): array
    {
        $url ??= Integrations::boutiqueUrl();
        $jeton ??= Integrations::boutiqueJeton();
        if (! $url || ! $jeton) {
            return ['ok' => false, 'message' => 'Adresse ou jeton manquant.'];
        }
        try {
            $reponse = Http::withToken($jeton)->acceptJson()->timeout(10)->get(rtrim($url, '/').'/api/v1/boutique/catalogue');
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Gestion injoignable : '.$e->getMessage()];
        }

        return match (true) {
            $reponse->successful() => ['ok' => true, 'message' => count((array) $reponse->json('products')).' article(s) en vente dans la gestion.', 'nombre' => count((array) $reponse->json('products'))],
            $reponse->status() === 401 => ['ok' => false, 'message' => 'Jeton refusé par la gestion.'],
            $reponse->status() === 403 => ['ok' => false, 'message' => 'Application non marquée « Boutique en ligne » dans la gestion, ou module Boutique inactif.'],
            default => ['ok' => false, 'message' => 'Réponse inattendue de la gestion ('.$reponse->status().').'],
        };
    }

    /** @return array{articles: array<string, array<string, mixed>>, frais: bool} */
    private static function charger(): array
    {
        if (self::$memoire !== null) {
            return self::$memoire;
        }
        if (! self::configure()) {
            return self::$memoire = ['articles' => [], 'frais' => false];
        }
        $copie = Cache::get(self::CACHE);
        if (is_array($copie) && isset($copie['articles'])) {
            return self::$memoire = $copie;
        }
        try {
            $reponse = Http::withToken((string) Integrations::boutiqueJeton())->acceptJson()->timeout(6)
                ->get(Integrations::boutiqueUrl().'/api/v1/boutique/catalogue');
            if ($reponse->successful()) {
                $articles = collect((array) $reponse->json('products'))->filter(fn ($p) => is_array($p) && filled($p['sku'] ?? null))->keyBy('sku')->all();
                Cache::put(self::CACHE, $etat = ['articles' => $articles, 'frais' => true], now()->addMinutes(self::MINUTES));
                Cache::forever(self::SECOURS, $articles);

                return self::$memoire = $etat;
            }
            report(new \RuntimeException('Catalogue de la boutique : réponse '.$reponse->status().' de la gestion.'));
        } catch (Throwable $e) {
            report($e);
        }
        // Gestion muette : la dernière bonne réponse, gardée une minute pour ne pas rappeler la gestion à chaque page.
        Cache::put(self::CACHE, $etat = ['articles' => (array) Cache::get(self::SECOURS, []), 'frais' => false], now()->addMinute());

        return self::$memoire = $etat;
    }

    /** Remet la mémoire de la requête à zéro (tests, file d'attente). */
    public static function reinitialiser(): void
    {
        self::$memoire = null;
    }
}
