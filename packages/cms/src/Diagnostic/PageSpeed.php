<?php

namespace Appolo\Cms\Diagnostic;

use Appolo\Cms\Support\Integrations;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Mesure de vitesse par l'API PageSpeed Insights de Google (Lighthouse), sur mobile et sur ordinateur, en parallèle.
 * Clé facultative (Configuration › Modules › Diagnostic offert) : sans clé, l'API répond mais avec un quota partagé très bas. Une mesure qui
 * échoue renvoie null ; le diagnostic se fait alors sans la vitesse mesurée par Google.
 */
class PageSpeed
{
    public const API = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

    /** Appels en IPv4 : Google voit l'adresse IPv4 du serveur, celle qu'on autorise dans la restriction de la clé. */
    public const OPTIONS = ['force_ip_resolve' => 'v4'];

    /** @return array{mobile: ?array, ordinateur: ?array} */
    public function mesurer(string $url): array
    {
        $requete = fn (string $strategie) => array_filter([
            'url' => $url, 'strategy' => $strategie, 'category' => 'performance', 'locale' => 'fr',
            'key' => Integrations::pageSpeedKey(),
        ]);
        try {
            $reponses = Http::pool(fn (Pool $pool) => [
                $pool->as('mobile')->withOptions(self::OPTIONS)->timeout(90)->get(self::API, $requete('mobile')),
                $pool->as('ordinateur')->withOptions(self::OPTIONS)->timeout(90)->get(self::API, $requete('desktop')),
            ]);
        } catch (\Throwable) {
            return ['mobile' => null, 'ordinateur' => null];
        }

        return ['mobile' => $this->lire($reponses['mobile'] ?? null), 'ordinateur' => $this->lire($reponses['ordinateur'] ?? null)];
    }

    /** @return ?array{score: int, lcp: ?float, cls: ?float, tbt: ?float} */
    private function lire(mixed $reponse): ?array
    {
        if (! $reponse instanceof Response || ! $reponse->successful()) {
            return null;
        }
        $score = $reponse->json('lighthouseResult.categories.performance.score');
        if (! is_numeric($score)) {
            return null;
        }
        $audit = fn (string $id) => is_numeric($v = $reponse->json("lighthouseResult.audits.$id.numericValue")) ? (float) $v : null;

        return [
            'score' => (int) round($score * 100),
            'lcp' => ($lcp = $audit('largest-contentful-paint')) !== null ? round($lcp / 1000, 1) : null,
            'cls' => ($cls = $audit('cumulative-layout-shift')) !== null ? round($cls, 2) : null,
            'tbt' => $audit('total-blocking-time'),
        ];
    }
}
