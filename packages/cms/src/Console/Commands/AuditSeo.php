<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Audit SEO du site, page par page (critère de fin du lot L5) : chaque page publiée et chaque guide est rendu
 * comme pour un visiteur, puis contrôlé. Erreurs bloquantes : réponse autre que 200, H1 absent ou multiple,
 * titre ou description absents ou en double, adresse canonique absente, image sans texte alternatif,
 * lien interne cassé, données structurées illisibles. Avertissements : longueurs du titre et de la description,
 * images sans dimensions. Code de sortie 1 s'il reste une erreur.
 */
class AuditSeo extends Command
{
    protected $signature = 'cms:audit-seo {--avertissements : affiche aussi les avertissements}';

    protected $description = 'Contrôle le référencement de chaque page publiée et de chaque guide';

    /** @var array<string, int> statut final de chaque lien interne déjà vérifié */
    private array $links = [];

    public function handle(Kernel $kernel): int
    {
        $paths = Page::published()->orderBy('path')->get()->reject(fn (Page $p) => $p->seo('noindex'))->pluck('path')
            ->merge(Guide::published()->exists() ? [Guide::racine()] : [])
            ->merge(Guide::published()->get()->reject(fn (Guide $g) => $g->seo('noindex'))->map->path())
            ->merge(Realisation::active() && Realisation::published()->exists() ? ['/realisations'] : [])
            ->merge(Realisation::active() ? Realisation::published()->get()->reject(fn (Realisation $r) => $r->seo('noindex'))->map->path() : [])
            ->unique()->values();

        $errors = $warnings = [];
        $titles = $descriptions = [];

        foreach ($paths as $path) {
            $response = $this->fetch($kernel, $path);
            if ($response->getStatusCode() !== 200) {
                $errors[] = [$path, 'Réponse '.$response->getStatusCode()];

                continue;
            }

            $dom = new \DOMDocument;
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8"?>'.$response->getContent());
            libxml_clear_errors();
            $x = new \DOMXPath($dom);

            $h1 = $x->query('//h1')->length;
            if ($h1 !== 1) {
                $errors[] = [$path, $h1 === 0 ? 'Aucun H1' : "$h1 titres H1"];
            }
            if (! $x->query('/html[@lang]')->length) {
                $errors[] = [$path, 'Langue du document absente'];
            }

            $title = trim((string) $x->query('//title')->item(0)?->textContent);
            $description = trim((string) $x->query('//meta[@name="description"]/@content')->item(0)?->nodeValue);
            $canonical = (string) $x->query('//link[@rel="canonical"]/@href')->item(0)?->nodeValue;

            if ($title === '') {
                $errors[] = [$path, 'Titre absent'];
            } else {
                $titles[$title][] = $path;
                $len = mb_strlen($title);
                if ($len > 65 || $len < 15) {
                    $warnings[] = [$path, "Titre de $len caractères (conseillé : 15 à 65)"];
                }
            }
            if ($description === '') {
                $errors[] = [$path, 'Description absente'];
            } else {
                $descriptions[$description][] = $path;
                $len = mb_strlen($description);
                if ($len > 160 || $len < 70) {
                    $warnings[] = [$path, "Description de $len caractères (conseillé : 70 à 160)"];
                }
            }
            if (! preg_match('#^https?://#', $canonical)) {
                $errors[] = [$path, 'Adresse canonique absente ou relative'];
            }

            foreach ($x->query('//main//img') as $img) {
                /** @var \DOMElement $img */
                if (! $img->hasAttribute('alt')) {
                    $errors[] = [$path, 'Image sans texte alternatif : '.basename((string) parse_url($img->getAttribute('src'), PHP_URL_PATH))];
                } elseif (! $img->hasAttribute('width')) {
                    $warnings[] = [$path, 'Image sans dimensions : '.basename((string) parse_url($img->getAttribute('src'), PHP_URL_PATH))];
                }
            }

            foreach ($x->query('//script[@type="application/ld+json"]') as $script) {
                if (json_decode($script->textContent) === null) {
                    $errors[] = [$path, 'Données structurées illisibles'];
                }
            }

            foreach ($x->query('//a[@href]') as $a) {
                $href = $a->getAttribute('href');
                $host = parse_url($href, PHP_URL_HOST);
                if ($host && $host !== parse_url(url('/'), PHP_URL_HOST)) {
                    continue;
                }
                $target = parse_url($href, PHP_URL_PATH);
                if (! is_string($target) || ! str_starts_with($target, '/') || str_starts_with($href, '//')) {
                    continue;
                }
                $status = $this->links[$target] ??= $this->finalStatus($kernel, $target);
                if ($status !== 200) {
                    $errors[] = [$path, "Lien cassé vers $target ($status)"];
                }
            }
        }

        foreach ([$titles, $descriptions] as $i => $seen) {
            foreach ($seen as $text => $where) {
                if (count($where) > 1) {
                    $errors[] = [implode(', ', $where), ($i ? 'Description' : 'Titre').' en double : « '.mb_strimwidth($text, 0, 70, '…').' »'];
                }
            }
        }

        $errors = array_values(array_unique($errors, SORT_REGULAR));
        $this->info(count($paths).' adresses contrôlées, '.count($errors).' erreur(s), '.count($warnings).' avertissement(s).');
        if ($errors) {
            $this->table(['Adresse', 'Erreur'], $errors);
        }
        if ($warnings && $this->option('avertissements')) {
            $this->table(['Adresse', 'Avertissement'], $warnings);
        }

        return $errors ? self::FAILURE : self::SUCCESS;
    }

    private function fetch(Kernel $kernel, string $path): Response
    {
        $request = Request::create(url($path));
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return $response;
    }

    /** Statut au bout des redirections (5 au plus). */
    private function finalStatus(Kernel $kernel, string $path): int
    {
        for ($i = 0; $i < 5; $i++) {
            $response = $this->fetch($kernel, $path);
            if (! $response->isRedirection()) {
                return $response->getStatusCode();
            }
            $path = (string) parse_url((string) $response->headers->get('Location'), PHP_URL_PATH);
        }

        return 310;
    }
}
