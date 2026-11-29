<?php

namespace Appolo\Cms\Diagnostic;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Analyse d'un site pour le diagnostic offert : vitesse (PageSpeed Insights), référencement et technique, lus sur la
 * page d'accueil donnée, son robots.txt et son plan du site. Chaque contrôle a un statut (ok, soon = à améliorer,
 * late = à corriger), une note de 0 à 1 et un poids ; le score sur 100 est leur moyenne pondérée, les trois priorités
 * sont les contrôles qui coûtent le plus de points. Rien n'est exécuté sur le site analysé : quelques requêtes GET.
 */
class Analyse
{
    public const GROUPES = ['vitesse' => 'Vitesse', 'referencement' => 'Référencement', 'technique' => 'Technique'];

    private const NOTES = ['ok' => 1.0, 'soon' => 0.5, 'late' => 0.0];

    public function __construct(private PageSpeed $pageSpeed) {}

    /**
     * @return array{url_finale: string, score: int, controles: list<array<string, mixed>>, priorites: list<array<string, mixed>>, mesure_google: bool}
     *
     * @throws RuntimeException site injoignable ou adresse refusée (message lisible par le visiteur)
     */
    public function analyser(string $url): array
    {
        $page = $this->recuperer($url);
        $finale = $page['url'];
        $html = $page['reponse']->body();
        $dom = $this->dom($html);
        $x = new DOMXPath($dom);
        $c = [];

        // Vitesse ----------------------------------------------------------------------------------------------------------
        $google = $this->pageSpeed->mesurer($finale);
        if ($m = $google['mobile']) {
            $c[] = $this->controle('perf_mobile', 'vitesse', 'Vitesse sur mobile', $m['score'].'/100', $this->seuil($m['score'], 90, 50, true), 3,
                'Allégez les images et les scripts de la page d\'accueil : sur mobile, chaque seconde d\'attente fait partir des visiteurs.', $m['score'] / 100);
            if ($m['lcp'] !== null) {
                $c[] = $this->controle('lcp', 'vitesse', 'Affichage du contenu principal (mobile)', $this->secondes($m['lcp']), $this->seuil($m['lcp'], 2.5, 4.0), 2,
                    'Le contenu principal met trop de temps à s\'afficher : compressez l\'image du haut de page et chargez-la en priorité.');
            }
            if ($m['cls'] !== null) {
                $c[] = $this->controle('cls', 'vitesse', 'Stabilité de l\'affichage', str_replace('.', ',', (string) $m['cls']), $this->seuil($m['cls'], 0.1, 0.25), 1,
                    'Des éléments bougent pendant le chargement : réservez la place des images et des bandeaux.');
            }
        }
        if ($o = $google['ordinateur']) {
            $c[] = $this->controle('perf_ordinateur', 'vitesse', 'Vitesse sur ordinateur', $o['score'].'/100', $this->seuil($o['score'], 90, 50, true), 1,
                'Le site est lent même sur ordinateur : vérifiez l\'hébergement et le poids des pages.', $o['score'] / 100);
        }
        $c[] = $this->controle('serveur', 'vitesse', 'Temps de réponse du serveur', $this->secondes(round($page['duree'], 1)), $this->seuil($page['duree'], 0.8, 1.8), 1,
            'Le serveur répond lentement : un hébergement plus rapide ou un cache des pages réglerait ce point.');

        // Référencement ------------------------------------------------------------------------------------------------------
        $titre = trim((string) $x->evaluate('string(//title)'));
        $lt = mb_strlen($titre);
        $c[] = $this->controle('titre', 'referencement', 'Titre de la page', $lt ? $lt.' caractères' : 'Absent', $lt === 0 ? 'late' : ($lt >= 10 && $lt <= 65 ? 'ok' : 'soon'), 2,
            $lt === 0 ? 'Donnez un titre à la page : c\'est la ligne bleue affichée par Google.' : 'Ajustez le titre entre 10 et 65 caractères pour qu\'il s\'affiche en entier dans Google.');

        $description = trim((string) $x->evaluate('string(//meta[translate(@name,"DESCRIPTION","description")="description"]/@content)'));
        $ld = mb_strlen($description);
        $c[] = $this->controle('description', 'referencement', 'Description pour Google', $ld ? $ld.' caractères' : 'Absente', $ld === 0 ? 'late' : ($ld >= 50 && $ld <= 160 ? 'ok' : 'soon'), 2,
            $ld === 0 ? 'Rédigez une description de 50 à 160 caractères : Google l\'affiche sous le titre et elle donne envie de cliquer.' : 'Ajustez la description entre 50 et 160 caractères.');

        $h1 = $x->query('//h1')->length;
        $c[] = $this->controle('h1', 'referencement', 'Titre principal (H1)', $h1 === 0 ? 'Absent' : ($h1 === 1 ? 'Unique' : $h1.' titres'), $h1 === 1 ? 'ok' : ($h1 === 0 ? 'late' : 'soon'), 2,
            $h1 === 0 ? 'Ajoutez un titre principal (H1) qui dit ce que vous faites et où.' : 'Gardez un seul titre principal (H1) par page.');

        $robotsMeta = strtolower((string) $x->evaluate('string(//meta[translate(@name,"ROBOTS","robots")="robots"]/@content)').' '.strtolower((string) $page['reponse']->header('X-Robots-Tag')));
        $robots = $this->robots($finale);
        $bloque = str_contains($robotsMeta, 'noindex') || $robots['tout_bloque'];
        $c[] = $this->controle('indexation', 'referencement', 'Visible par Google', $bloque ? 'Bloqué' : 'Oui', $bloque ? 'late' : 'ok', 4,
            'La page interdit à Google de l\'indexer (balise noindex ou robots.txt) : elle ne peut pas apparaître dans les résultats.');

        $sitemap = $robots['sitemap'] || $this->existe($this->racine($finale).'/sitemap.xml');
        $c[] = $this->controle('sitemap', 'referencement', 'Plan du site (sitemap)', $sitemap ? 'Présent' : 'Absent', $sitemap ? 'ok' : 'soon', 1,
            'Publiez un plan du site (sitemap.xml) et déclarez-le à Google pour que toutes vos pages soient trouvées.');
        $c[] = $this->controle('robots', 'referencement', 'Fichier robots.txt', $robots['present'] ? 'Présent' : 'Absent', $robots['present'] ? 'ok' : 'soon', 1,
            'Ajoutez un fichier robots.txt qui indique l\'adresse du plan du site.');

        $jsonLd = $x->query('//script[@type="application/ld+json"]')->length > 0;
        $c[] = $this->controle('donnees', 'referencement', 'Données structurées', $jsonLd ? 'Présentes' : 'Absentes', $jsonLd ? 'ok' : 'soon', 1,
            'Décrivez votre entreprise en données structurées (adresse, téléphone, horaires) : Google s\'en sert pour sa fiche et ses résultats enrichis.');

        $og = ($x->query('//meta[@property="og:title"]')->length > 0) + ($x->query('//meta[@property="og:image"]')->length > 0);
        $c[] = $this->controle('partage', 'referencement', 'Aperçu sur les réseaux sociaux', ['Absent', 'Incomplet', 'Complet'][$og], $og === 2 ? 'ok' : 'soon', 1,
            'Ajoutez un titre et une image de partage (balises Open Graph) : vos liens seront plus attirants sur LinkedIn ou Facebook.');

        $images = $x->query('//img');
        if ($images->length > 0) {
            $sansAlt = 0;
            foreach ($images as $img) {
                $sansAlt += $img->hasAttribute('alt') ? 0 : 1;
            }
            $part = ($images->length - $sansAlt) / $images->length;
            $c[] = $this->controle('alt', 'referencement', 'Images décrites (texte alternatif)', $sansAlt ? $sansAlt.' sur '.$images->length.' sans texte' : 'Toutes', $this->seuil($part, 0.9, 0.6, true), 1,
                'Décrivez chaque image (attribut alt) : utile pour Google Images et pour les personnes malvoyantes.');
        }

        // Technique ---------------------------------------------------------------------------------------------------------
        $https = str_starts_with($finale, 'https://');
        $c[] = $this->controle('https', 'technique', 'Connexion sécurisée (HTTPS)', $https ? 'Oui' : 'Non', $https ? 'ok' : 'late', 3,
            'Passez le site en HTTPS : les navigateurs affichent « Non sécurisé » et Google le pénalise.');
        if ($https) {
            $redirige = $this->redirigeVersHttps(preg_replace('~^https://~', 'http://', $finale));
            $c[] = $this->controle('redirection', 'technique', 'Redirection vers HTTPS', $redirige ? 'Oui' : 'Non', $redirige ? 'ok' : 'soon', 1,
                'Redirigez l\'adresse en http:// vers https:// pour qu\'il n\'existe qu\'une version du site.');
        }
        $viewport = str_contains(strtolower((string) $x->evaluate('string(//meta[translate(@name,"VIEWPORT","viewport")="viewport"]/@content)')), 'width=device-width');
        $c[] = $this->controle('mobile', 'technique', 'Adapté au téléphone', $viewport ? 'Oui' : 'Non', $viewport ? 'ok' : 'late', 3,
            'Le site n\'est pas prévu pour les téléphones : plus de la moitié des visites se font sur mobile.');
        $lang = trim((string) $x->evaluate('string(/html/@lang)'));
        $c[] = $this->controle('langue', 'technique', 'Langue déclarée', $lang ?: 'Non', $lang ? 'ok' : 'soon', 1,
            'Déclarez la langue de la page (attribut lang) pour les moteurs de recherche et les lecteurs d\'écran.');
        $canonical = $x->query('//link[translate(@rel,"CANONICAL","canonical")="canonical"]')->length > 0;
        $c[] = $this->controle('canonique', 'technique', 'Adresse de référence (canonical)', $canonical ? 'Oui' : 'Non', $canonical ? 'ok' : 'soon', 1,
            'Indiquez l\'adresse de référence de chaque page (balise canonical) pour éviter les doublons dans Google.');

        return ['url_finale' => $finale, 'score' => $this->score($c), 'controles' => $c, 'priorites' => $this->priorites($c), 'mesure_google' => (bool) $google['mobile']];
    }

    /** @param list<array<string, mixed>> $controles */
    public function score(array $controles): int
    {
        $poids = array_sum(array_column($controles, 'poids'));

        return $poids ? (int) round(100 * array_sum(array_map(fn ($c) => $c['note'] * $c['poids'], $controles)) / $poids) : 0;
    }

    /**
     * Les trois contrôles qui coûtent le plus de points.
     *
     * @param  list<array<string, mixed>>  $controles
     * @return list<array<string, mixed>>
     */
    public function priorites(array $controles): array
    {
        $manques = array_values(array_filter($controles, fn ($c) => $c['statut'] !== 'ok'));
        usort($manques, fn ($a, $b) => ($b['poids'] * (1 - $b['note'])) <=> ($a['poids'] * (1 - $a['note'])));

        return array_slice($manques, 0, 3);
    }

    /** @return array<string, mixed> */
    private function controle(string $cle, string $groupe, string $libelle, string $valeur, string $statut, int $poids, string $conseil, ?float $note = null): array
    {
        return ['cle' => $cle, 'groupe' => $groupe, 'libelle' => $libelle, 'valeur' => $valeur, 'statut' => $statut, 'poids' => $poids,
            'note' => round($note ?? self::NOTES[$statut], 2), 'conseil' => $conseil];
    }

    /** ok, soon ou late selon deux seuils (plus petit = mieux, sauf $grandMieux). */
    private function seuil(float $valeur, float $bon, float $moyen, bool $grandMieux = false): string
    {
        return $grandMieux
            ? ($valeur >= $bon ? 'ok' : ($valeur >= $moyen ? 'soon' : 'late'))
            : ($valeur <= $bon ? 'ok' : ($valeur <= $moyen ? 'soon' : 'late'));
    }

    private function secondes(float $s): string
    {
        return str_replace('.', ',', (string) $s).' s';
    }

    /**
     * Page d'accueil, redirections suivies une à une (5 au plus), chaque adresse contrôlée et la connexion épinglée sur l'IP vérifiée.
     *
     * @return array{url: string, reponse: Response, duree: float}
     */
    private function recuperer(string $url): array
    {
        for ($i = 0; $i <= 5; $i++) {
            $debut = microtime(true);
            $reponse = $this->get($url, 12);
            if ($reponse === null) {
                throw new RuntimeException('Le site ne répond pas à cette adresse.');
            }
            $duree = microtime(true) - $debut;
            if ($reponse->redirect() && filled($location = $reponse->header('Location'))) {
                $url = $this->absolue($location, $url);

                continue;
            }
            if (! $reponse->successful()) {
                throw new RuntimeException('Le site répond avec une erreur '.$reponse->status().'.');
            }
            if (! str_contains(strtolower((string) $reponse->header('Content-Type')), 'html')) {
                throw new RuntimeException('Cette adresse ne mène pas à une page web.');
            }

            return ['url' => $url, 'reponse' => $reponse, 'duree' => $duree];
        }

        throw new RuntimeException('Le site redirige trop de fois.');
    }

    /** GET vers une adresse publique contrôlée, sans suivre les redirections ; null si refusée ou injoignable. */
    private function get(string $url, int $timeout = 8): ?Response
    {
        if (! ($ip = AdressePublique::ip($url))) {
            throw new RuntimeException('Cette adresse ne peut pas être analysée.');
        }
        $hote = (string) parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT) ?: (str_starts_with($url, 'https') ? 443 : 80);
        try {
            return Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => [$hote.':'.$port.':'.(str_contains($ip, ':') ? '['.$ip.']' : $ip)]],
            ])->withUserAgent('Mozilla/5.0 (compatible; DiagnosticSite/1.0; +'.config('app.url').')')
                ->timeout($timeout)->connectTimeout(6)->get($url);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{present: bool, sitemap: bool, tout_bloque: bool} */
    private function robots(string $url): array
    {
        try {
            $r = $this->get($this->racine($url).'/robots.txt');
        } catch (RuntimeException) {
            $r = null;
        }
        if (! $r?->successful()) {
            return ['present' => false, 'sitemap' => false, 'tout_bloque' => false];
        }
        $texte = mb_substr($r->body(), 0, 100_000);
        $toutBloque = false;
        $pourTous = false;
        foreach (preg_split('/\R/', $texte) as $ligne) {
            $ligne = trim(preg_replace('/#.*$/', '', $ligne));
            if (preg_match('/^user-agent:\s*(.+)$/i', $ligne, $m)) {
                $pourTous = trim($m[1]) === '*';
            } elseif ($pourTous && preg_match('/^disallow:\s*\/\s*$/i', $ligne)) {
                $toutBloque = true;
            }
        }

        return ['present' => true, 'sitemap' => (bool) preg_match('/^\s*sitemap:\s*\S+/im', $texte), 'tout_bloque' => $toutBloque];
    }

    private function existe(string $url): bool
    {
        try {
            return (bool) $this->get($url)?->successful();
        } catch (RuntimeException) {
            return false;
        }
    }

    private function redirigeVersHttps(string $httpUrl): bool
    {
        try {
            $r = $this->get($httpUrl);
        } catch (RuntimeException) {
            return false;
        }

        return $r !== null && $r->redirect() && str_starts_with(strtolower((string) $r->header('Location')), 'https://');
    }

    private function racine(string $url): string
    {
        $p = parse_url($url);

        return $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
    }

    private function absolue(string $location, string $base): string
    {
        if (preg_match('~^https?://~i', $location)) {
            return $location;
        }
        if (str_starts_with($location, '//')) {
            return parse_url($base, PHP_URL_SCHEME).':'.$location;
        }

        return $this->racine($base).(str_starts_with($location, '/') ? $location : '/'.$location);
    }

    private function dom(string $html): DOMDocument
    {
        $dom = new DOMDocument;
        $precedent = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>'.mb_substr($html, 0, 2_000_000), LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($precedent);

        return $dom;
    }
}
