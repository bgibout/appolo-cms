<?php

namespace Appolo\Cms\Support;

use Appolo\Cms\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Thème du site : jetons de couleur (clair et sombre), polices, arrondis et mode d'affichage.
 *
 * La feuille du paquet (site.css) n'emploie que ces jetons. Un préréglage donne toutes les valeurs ; les réglages
 * du site (Configuration › Apparence › Thème) en remplacent quelques-unes. Quand une couleur de base est remplacée, ses déclinaisons
 * (fond léger, texte sur fond clair…) sont recalculées par color-mix, sauf si elles sont réglées elles aussi.
 */
class Theme
{
    /** Couleurs réglables dans l'admin, avec leur rôle. */
    public const COULEURS = [
        'brand' => 'Couleur principale',
        'accent' => 'Couleur des actions (boutons, accents)',
        'deep' => 'Fond des bandes sombres',
        'bg' => 'Fond de page',
        'tint' => 'Fond des bandes teintées',
        'ink' => 'Texte',
        'muted' => 'Texte secondaire',
        'line' => 'Filets et bordures',
    ];

    /** Déclinaisons recalculées quand la couleur de base est remplacée (expression CSS). */
    private const DERIVES = [
        'brand' => ['brand-soft' => 'color-mix(in srgb, var(--brand) 14%, var(--bg))', 'brand-text' => 'color-mix(in srgb, var(--brand) 80%, var(--ink))'],
        'accent' => ['accent-soft' => 'color-mix(in srgb, var(--accent) 16%, var(--bg))', 'accent-text' => 'color-mix(in srgb, var(--accent) 70%, var(--ink))'],
        'deep' => ['deep-ink' => 'color-mix(in srgb, var(--deep) 6%, #fff)', 'deep-muted' => 'color-mix(in srgb, var(--deep) 30%, #fff)'],
    ];

    /** Polices servies par le site (licence SIL OFL), fichiers dans resources/dist/fonts. */
    public const POLICES = [
        'figtree' => ['nom' => 'Figtree', 'repli' => 'system-ui, -apple-system, "Segoe UI", sans-serif', 'graisses' => '300 900'],
        'inter' => ['nom' => 'Inter', 'repli' => 'system-ui, -apple-system, "Segoe UI", sans-serif', 'graisses' => '100 900'],
        'public-sans' => ['nom' => 'Public Sans', 'repli' => '"Helvetica Neue", Arial, sans-serif', 'graisses' => '100 900'],
        'schibsted-grotesk' => ['nom' => 'Schibsted Grotesk', 'repli' => '"Helvetica Neue", Arial, sans-serif', 'graisses' => '400 900'],
        'geist' => ['nom' => 'Geist', 'repli' => 'system-ui, -apple-system, "Segoe UI", sans-serif', 'graisses' => '100 900'],
        'geist-mono' => ['nom' => 'Geist Mono', 'repli' => 'ui-monospace, Menlo, monospace', 'graisses' => '100 900'],
        'jetbrains-mono' => ['nom' => 'JetBrains Mono', 'repli' => 'ui-monospace, Menlo, monospace', 'graisses' => '100 800'],
        'plus-jakarta-sans' => ['nom' => 'Plus Jakarta Sans', 'repli' => 'system-ui, -apple-system, "Segoe UI", sans-serif', 'graisses' => '200 800'],
        'open-sans' => ['nom' => 'Open Sans', 'repli' => '"Helvetica Neue", Arial, sans-serif', 'graisses' => '300 800'],
        'caveat' => ['nom' => 'Caveat', 'repli' => '"Segoe Print", "Bradley Hand", cursive', 'graisses' => '400 700'],
        'systeme' => ['nom' => null, 'repli' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif', 'graisses' => null],
    ];

    /** Familles de repli d'une police déposée par le site. */
    public const FAMILLES = [
        'sans' => ['label' => 'Sans empattement', 'repli' => 'system-ui, -apple-system, "Segoe UI", sans-serif'],
        'serif' => ['label' => 'Avec empattements', 'repli' => 'Georgia, "Times New Roman", serif'],
        'mono' => ['label' => 'Chasse fixe', 'repli' => 'ui-monospace, Menlo, monospace'],
    ];

    private const LATIN = 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD';

    private const LATIN_EXT = 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+1E00-1E9F, U+20A0-20AB, U+20AD-20C0, U+2C60-2C7F, U+A720-A7FF';

    private const OMBRE_CLAIRE = '0 18px 40px -18px color-mix(in srgb, var(--ink) 35%, transparent)';

    private const OMBRE_SOMBRE = '0 18px 40px -18px rgba(0, 0, 0, .7)';

    public const RAYONS = ['net' => 'Net (6 px)', 'doux' => 'Doux (14 px)', 'rond' => 'Rond (18 px)'];

    public const BOUTONS = ['pilule' => 'Pilule', 'arrondi' => 'Arrondi', 'carre' => 'Presque carré'];

    /**
     * Allure générale : affirmée (titres très gras, grands boutons), sobre (dessin d'origine des sites IrisPlay) ou dessinée
     * (mots clés soulignés d'un trait à la main, surtitres manuscrits, bandes de couleur en panneaux arrondis, cartes ombrées),
     * ou à bandeaux (titres semi-gras, bandeaux photo voilés sur toute la largeur, boutons à trait, visuels à angles droits).
     */
    public const ALLURES = ['affirmee' => 'Affirmée', 'sobre' => 'Sobre', 'dessinee' => 'Dessinée', 'bandeaux' => 'Bandeaux photo'];

    public const MODES = ['auto' => 'Selon l\'appareil (clair ou sombre)', 'clair' => 'Toujours clair', 'sombre' => 'Toujours sombre'];

    /** Préréglages repris des trois sites d'origine. Les clés de couleur sont les jetons CSS sans « -- ». */
    public const PRESETS = [
        'appolo' => [
            'label' => 'APPOLO (vert et ambre, d\'après Concours en ligne)',
            'clair' => [
                'bg' => '#ffffff', 'tint' => '#f1f7f4', 'ink' => '#0e2a20', 'muted' => '#4a6358', 'line' => '#d6e6de',
                'brand' => '#115c40', 'brand-ink' => '#ffffff', 'brand-soft' => '#ddefe5', 'brand-text' => '#115c40',
                'accent' => '#f5a524', 'accent-ink' => '#0e2a20', 'accent-text' => '#8a5300', 'accent-soft' => '#fff3dc',
                'deep' => '#0c4f3c', 'deep-ink' => '#e8f4ee', 'deep-muted' => '#a9cdbc', 'bezel' => '#0e2a20',
                'ok' => '#15803d', 'warn' => '#b45309', 'no' => '#b91c1c', 'shadow' => self::OMBRE_CLAIRE,
            ],
            'sombre' => [
                'bg' => '#0b1914', 'tint' => '#11241d', 'ink' => '#e7f2ec', 'muted' => '#a3bdb1', 'line' => '#24423a',
                'brand' => '#2e8c63', 'brand-ink' => '#ffffff', 'brand-soft' => '#173026', 'brand-text' => '#6fd3a5',
                'accent' => '#f5a524', 'accent-ink' => '#0e2a20', 'accent-text' => '#f7be5c', 'accent-soft' => '#2b2412',
                'deep' => '#08281e', 'deep-ink' => '#e8f4ee', 'deep-muted' => '#9fc5b3', 'bezel' => '#020806',
                'ok' => '#4ade80', 'warn' => '#fbbf24', 'no' => '#f87171', 'shadow' => self::OMBRE_SOMBRE,
            ],
            'police_titres' => 'figtree', 'police_texte' => 'figtree', 'police_etiquettes' => 'figtree',
            'rayon' => 'rond', 'boutons' => 'pilule', 'graisse_boutons' => 800, 'taille_texte' => 17,
        ],
        'irisplay' => [
            'label' => 'IrisPlay (bleu, écrans)',
            'clair' => [
                'bg' => '#ffffff', 'tint' => '#f3f5fc', 'ink' => '#0c1230', 'muted' => '#5b6488', 'line' => '#e2e6f3',
                'brand' => '#0743f7', 'brand-ink' => '#ffffff', 'brand-soft' => '#e9efff', 'brand-text' => '#0743f7',
                'accent' => '#0743f7', 'accent-ink' => '#ffffff', 'accent-text' => '#0743f7', 'accent-soft' => '#e9efff',
                'deep' => '#0a1240', 'deep-ink' => '#eef1ff', 'deep-muted' => '#b8c0e6', 'bezel' => '#10131c',
                'ok' => '#15803d', 'warn' => '#b45309', 'no' => '#b91c1c', 'shadow' => self::OMBRE_CLAIRE,
            ],
            'sombre' => [
                'bg' => '#0b0f22', 'tint' => '#111734', 'ink' => '#e9ecfa', 'muted' => '#9ba4c8', 'line' => '#232b50',
                'brand' => '#4d74ff', 'brand-ink' => '#ffffff', 'brand-soft' => '#18204a', 'brand-text' => '#8ea6ff',
                'accent' => '#4d74ff', 'accent-ink' => '#ffffff', 'accent-text' => '#8ea6ff', 'accent-soft' => '#18204a',
                'deep' => '#050819', 'deep-ink' => '#e9ecfa', 'deep-muted' => '#a9b2da', 'bezel' => '#000000',
                'ok' => '#4ade80', 'warn' => '#fbbf24', 'no' => '#f87171', 'shadow' => self::OMBRE_SOMBRE,
            ],
            'police_titres' => 'inter', 'police_texte' => 'inter', 'police_etiquettes' => 'inter',
            'rayon' => 'doux', 'boutons' => 'arrondi', 'graisse_boutons' => 600, 'taille_texte' => 16, 'allure' => 'sobre',
        ],
        'oscar' => [
            'label' => 'OSCAR (encre et menthe)',
            'clair' => [
                'bg' => '#f7f8f5', 'tint' => '#ffffff', 'ink' => '#141b34', 'muted' => '#5a6378', 'line' => '#e0e4e1',
                'brand' => '#108556', 'brand-ink' => '#ffffff', 'brand-soft' => '#e2f6ec', 'brand-text' => '#108556',
                'accent' => '#2ed08a', 'accent-ink' => '#0b2a1c', 'accent-text' => '#108556', 'accent-soft' => '#e2f6ec',
                'deep' => '#141b34', 'deep-ink' => '#f2f4f8', 'deep-muted' => '#aeb5c8', 'bezel' => '#141b34',
                'ok' => '#108556', 'warn' => '#a3610a', 'no' => '#c23a36', 'shadow' => self::OMBRE_CLAIRE,
            ],
            'sombre' => [
                'bg' => '#0e1325', 'tint' => '#151b31', 'ink' => '#e9ecf5', 'muted' => '#a3aac0', 'line' => '#283150',
                'brand' => '#3edc97', 'brand-ink' => '#0b2a1c', 'brand-soft' => '#163a30', 'brand-text' => '#5fe3a8',
                'accent' => '#3edc97', 'accent-ink' => '#0b2a1c', 'accent-text' => '#5fe3a8', 'accent-soft' => '#163a30',
                'deep' => '#0a0f1f', 'deep-ink' => '#f2f4f8', 'deep-muted' => '#aeb5c8', 'bezel' => '#000000',
                'ok' => '#3edc97', 'warn' => '#f2b35c', 'no' => '#f07b76', 'shadow' => self::OMBRE_SOMBRE,
            ],
            'police_titres' => 'schibsted-grotesk', 'police_texte' => 'public-sans', 'police_etiquettes' => 'jetbrains-mono',
            'rayon' => 'doux', 'boutons' => 'carre', 'graisse_boutons' => 700, 'taille_texte' => 17,
        ],
        'agence' => [
            'label' => 'Agence (encre et framboise, épuré)',
            'clair' => [
                'bg' => '#ffffff', 'tint' => '#f4f5f7', 'ink' => '#111318', 'muted' => '#4a4f5c', 'line' => '#e3e5ea',
                'brand' => '#e61b48', 'brand-ink' => '#ffffff', 'brand-soft' => '#fde8ed', 'brand-text' => '#c8103b',
                'accent' => '#e61b48', 'accent-ink' => '#ffffff', 'accent-text' => '#c8103b', 'accent-soft' => '#fde8ed',
                'deep' => '#111318', 'deep-ink' => '#ffffff', 'deep-muted' => '#9ea3b0', 'bezel' => '#111318',
                'ok' => '#15803d', 'warn' => '#b45309', 'no' => '#b91c1c', 'shadow' => self::OMBRE_CLAIRE,
            ],
            'sombre' => [
                'bg' => '#0d0f13', 'tint' => '#15181e', 'ink' => '#eceef2', 'muted' => '#a4a9b5', 'line' => '#262a33',
                'brand' => '#e61b48', 'brand-ink' => '#ffffff', 'brand-soft' => '#2e1219', 'brand-text' => '#ff7d98',
                'accent' => '#e61b48', 'accent-ink' => '#ffffff', 'accent-text' => '#ff7d98', 'accent-soft' => '#2e1219',
                'deep' => '#050608', 'deep-ink' => '#eceef2', 'deep-muted' => '#9ea3b0', 'bezel' => '#000000',
                'ok' => '#4ade80', 'warn' => '#fbbf24', 'no' => '#f87171', 'shadow' => self::OMBRE_SOMBRE,
            ],
            'police_titres' => 'geist', 'police_texte' => 'geist', 'police_etiquettes' => 'geist-mono',
            'rayon' => 'doux', 'boutons' => 'arrondi', 'graisse_boutons' => 600, 'taille_texte' => 17,
        ],
        // « titres » : couleur des titres, propre à ce préréglage (les autres gardent celle du texte).
        'ethylia' => [
            'label' => 'Violet et marine, dessiné (d\'après ethylia)',
            'clair' => [
                'bg' => '#f6f5fb', 'tint' => '#ffffff', 'ink' => '#14152b', 'muted' => '#4b4d63', 'line' => '#e6e3f5', 'titres' => '#02074e', 'signal' => '#d4ff5a',
                'brand' => '#7861ff', 'brand-ink' => '#ffffff', 'brand-soft' => '#e1ddff', 'brand-text' => '#5b42e8',
                'accent' => '#6c52f5', 'accent-ink' => '#ffffff', 'accent-text' => '#5b42e8', 'accent-soft' => '#e1ddff',
                'deep' => '#02074e', 'deep-ink' => '#ffffff', 'deep-muted' => '#c9cbea', 'bezel' => '#1b1b1f',
                'ok' => '#178a4c', 'warn' => '#b45309', 'no' => '#b91c1c', 'shadow' => '0 1px 0 rgba(0, 0, 0, .04), 0 2px 7px rgba(0, 0, 0, .05), 0 12px 22px rgba(0, 0, 0, .06)',
            ],
            'sombre' => [
                'bg' => '#0b0d24', 'tint' => '#13163a', 'ink' => '#e8e9f7', 'muted' => '#a9abc8', 'line' => '#262a55', 'titres' => '#ffffff', 'signal' => '#d4ff5a',
                'brand' => '#7861ff', 'brand-ink' => '#ffffff', 'brand-soft' => '#262059', 'brand-text' => '#b3a8ff',
                'accent' => '#7861ff', 'accent-ink' => '#ffffff', 'accent-text' => '#b3a8ff', 'accent-soft' => '#262059',
                'deep' => '#02052e', 'deep-ink' => '#ffffff', 'deep-muted' => '#b9bbe0', 'bezel' => '#000000',
                'ok' => '#4ade80', 'warn' => '#fbbf24', 'no' => '#f87171', 'shadow' => self::OMBRE_SOMBRE,
            ],
            'police_titres' => 'plus-jakarta-sans', 'police_texte' => 'plus-jakarta-sans', 'police_etiquettes' => 'caveat',
            'rayon' => 'rond', 'boutons' => 'pilule', 'graisse_boutons' => 700, 'taille_texte' => 17, 'allure' => 'dessinee',
        ],
        'ecoeco' => [
            'label' => 'Rose et marine, bandeaux photo (d\'après Ecoeco)',
            'clair' => [
                'bg' => '#ffffff', 'tint' => '#f9f9f9', 'ink' => '#333333', 'muted' => '#5f5f5f', 'line' => '#e3e3e8', 'titres' => '#1f2f56',
                'brand' => '#ee4695', 'brand-ink' => '#ffffff', 'brand-soft' => '#fde6f0', 'brand-text' => '#d42a7b',
                'accent' => '#ee4695', 'accent-ink' => '#ffffff', 'accent-text' => '#d42a7b', 'accent-soft' => '#fde6f0',
                'deep' => '#1f2f56', 'deep-ink' => '#ffffff', 'deep-muted' => '#dfe3ee', 'bezel' => '#1f2f56',
                'ok' => '#15803d', 'warn' => '#b45309', 'no' => '#b91c1c', 'shadow' => '0 0 25px rgba(0, 0, 0, .2)',
            ],
            'sombre' => [
                'bg' => '#121a30', 'tint' => '#18223e', 'ink' => '#e8ebf4', 'muted' => '#b3bad0', 'line' => '#2d3a60', 'titres' => '#ffffff',
                'brand' => '#ee4695', 'brand-ink' => '#ffffff', 'brand-soft' => '#4a1c35', 'brand-text' => '#ff85bb',
                'accent' => '#ee4695', 'accent-ink' => '#ffffff', 'accent-text' => '#ff85bb', 'accent-soft' => '#4a1c35',
                'deep' => '#0d1529', 'deep-ink' => '#ffffff', 'deep-muted' => '#c3c9db', 'bezel' => '#000000',
                'ok' => '#4ade80', 'warn' => '#fbbf24', 'no' => '#f87171', 'shadow' => self::OMBRE_SOMBRE,
            ],
            'police_titres' => 'open-sans', 'police_texte' => 'open-sans', 'police_etiquettes' => 'open-sans',
            'rayon' => 'net', 'boutons' => 'pilule', 'graisse_boutons' => 400, 'taille_texte' => 16, 'allure' => 'bandeaux',
        ],
    ];

    /** Réglages du thème, complétés par le préréglage choisi. */
    public static function current(): array
    {
        $settings = (array) (Setting::get('theme') ?? []);
        // Essai d'un préréglage ou d'un mode par l'adresse (?theme=oscar&mode=sombre), réservé aux personnes connectées.
        if (app()->bound('request') && auth()->check()) {
            $query = request()->only(['theme', 'mode']);
            if (isset(self::PRESETS[$query['theme'] ?? ''])) {
                $settings = ['preset' => $query['theme']];
            }
            if (isset(self::MODES[$query['mode'] ?? ''])) {
                $settings['mode'] = $query['mode'];
            }
        }

        return self::resolve($settings);
    }

    /** @param  array<string, mixed>  $settings  réglages bruts (preset, mode, clair, sombre, polices…) */
    public static function resolve(array $settings): array
    {
        $preset = self::PRESETS[$settings['preset'] ?? 'appolo'] ?? self::PRESETS['appolo'];
        $theme = $preset;
        $theme['allure'] ??= 'affirmee';
        $theme['preset'] = isset(self::PRESETS[$settings['preset'] ?? '']) ? $settings['preset'] : 'appolo';
        $theme['mode'] = isset(self::MODES[$settings['mode'] ?? '']) ? $settings['mode'] : 'auto';
        $theme['polices'] = self::polices($settings);
        foreach (['police_titres', 'police_texte', 'police_etiquettes'] as $key) {
            if (isset($theme['polices'][$settings[$key] ?? ''])) {
                $theme[$key] = $settings[$key];
            }
        }
        foreach (['rayon' => self::RAYONS, 'boutons' => self::BOUTONS, 'allure' => self::ALLURES] as $key => $choices) {
            if (isset($choices[$settings[$key] ?? ''])) {
                $theme[$key] = $settings[$key];
            }
        }
        foreach (['clair', 'sombre'] as $mode) {
            foreach ((array) ($settings[$mode] ?? []) as $token => $value) {
                if (isset(self::COULEURS[$token]) && is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                    $theme[$mode][$token] = strtolower($value);
                    foreach (self::DERIVES[$token] ?? [] as $derived => $expression) {
                        $theme[$mode][$derived] = $expression;
                    }
                }
            }
        }

        return $theme;
    }

    /** Feuille du thème, insérée dans l'en-tête de chaque page après site.css. */
    public static function css(?array $theme = null): string
    {
        $theme ??= self::current();
        $common = self::fonts($theme).self::shape($theme);
        $light = self::vars($theme['clair']);
        $dark = self::vars($theme['sombre']).' color-scheme: dark;';

        return match ($theme['mode']) {
            'clair' => $common.":root { {$light} color-scheme: light; }",
            'sombre' => $common.":root { {$dark} }",
            default => $common.":root { {$light} }\n@media (prefers-color-scheme: dark) { :root:not([data-theme=\"light\"]) { {$dark} } }\n:root[data-theme=\"dark\"] { {$dark} }",
        };
    }

    /** Classe de la balise <html> selon l'allure (« allure-sobre », « allure-dessinee », « allure-bandeaux »), vide pour l'allure par défaut. */
    public static function classe(?array $theme = null): string
    {
        $theme ??= self::current();

        return match ($theme['allure'] ?? 'affirmee') {
            'sobre' => 'allure-sobre',
            'dessinee' => 'allure-dessinee',
            'bandeaux' => 'allure-bandeaux',
            default => '',
        };
    }

    /** Préréglages pour une liste de choix. */
    public static function presetOptions(): array
    {
        return array_map(fn (array $p) => $p['label'], self::PRESETS);
    }

    public static function fontOptions(?array $settings = null): array
    {
        $settings ??= (array) (Setting::get('theme') ?? []);

        return array_map(fn (array $f) => ($f['nom'] ?? 'Police du système').(isset($f['fichier']) ? ' (déposée)' : ''), self::polices($settings));
    }

    /**
     * Polices fournies par le CMS, puis celles déposées par le site (réglage theme.polices : nom, famille, fichier woff2
     * sur le disque public sous polices/). Une police déposée se choisit par la clé « site-{nom} ».
     */
    public static function polices(array $settings = []): array
    {
        $polices = self::POLICES;
        foreach ((array) ($settings['polices'] ?? []) as $police) {
            $nom = trim((string) ($police['nom'] ?? ''));
            $fichier = self::fichierPolice($police['fichier'] ?? null);
            if ($nom === '' || $fichier === null || ! preg_match('/^[\pL\pN \-]{1,40}$/u', $nom)) {
                continue;
            }
            $polices['site-'.Str::slug($nom)] = ['nom' => $nom, 'repli' => (self::FAMILLES[$police['famille'] ?? ''] ?? self::FAMILLES['sans'])['repli'],
                'graisses' => '100 900', 'fichier' => $fichier];
        }

        return $polices;
    }

    /** Chemin d'un fichier de police déposé, ou null s'il n'a pas la forme attendue. */
    public static function fichierPolice(mixed $chemin): ?string
    {
        $chemin = is_array($chemin) ? (string) (reset($chemin) ?: '') : (string) $chemin;

        return preg_match('#^polices/[A-Za-z0-9._-]+\.woff2$#', $chemin) && ! str_contains($chemin, '..') ? $chemin : null;
    }

    private static function vars(array $tokens): string
    {
        return collect($tokens)->map(fn (string $value, string $token) => "--{$token}: {$value};")->join(' ');
    }

    private static function stack(array $theme, string $font): string
    {
        $f = ($theme['polices'] ?? self::POLICES)[$font] ?? self::POLICES['systeme'];

        return ($f['nom'] ? '"'.$f['nom'].'", ' : '').$f['repli'];
    }

    private static function shape(array $theme): string
    {
        $radius = ['net' => '6px', 'doux' => '14px', 'rond' => '18px'][$theme['rayon']];
        $button = ['pilule' => '999px', 'arrondi' => '10px', 'carre' => '8px'][$theme['boutons']];

        return ':root { --f-display: '.self::stack($theme, $theme['police_titres']).'; --f-body: '.self::stack($theme, $theme['police_texte'])
            .'; --f-label: '.self::stack($theme, $theme['police_etiquettes']).'; --r: '.$radius.'; --r-btn: '.$button
            .'; --btn-fw: '.(int) $theme['graisse_boutons'].'; --fs-body: '.(int) $theme['taille_texte']."px; }\n";
    }

    /** @font-face des seules polices employées par le thème. */
    private static function fonts(array $theme): string
    {
        $css = '';
        foreach (array_unique([$theme['police_titres'], $theme['police_texte'], $theme['police_etiquettes']]) as $key) {
            $font = ($theme['polices'] ?? self::POLICES)[$key] ?? self::POLICES['systeme'];
            if (! $font['nom']) {
                continue;
            }
            if (isset($font['fichier'])) {
                $css .= '@font-face { font-family: "'.$font['nom'].'"; font-style: normal; font-display: swap; font-weight: '.$font['graisses']
                    .'; src: url("'.Storage::disk('public')->url($font['fichier']).'") format("woff2"); }'."\n";

                continue;
            }
            foreach (['latin-ext' => self::LATIN_EXT, 'latin' => self::LATIN] as $subset => $range) {
                $css .= '@font-face { font-family: "'.$font['nom'].'"; font-style: normal; font-display: swap; font-weight: '.$font['graisses']
                    .'; src: url("'.Assets::url("fonts/{$key}-{$subset}.woff2").'") format("woff2"); unicode-range: '.$range."; }\n";
            }
        }

        return $css;
    }

    /** Fichier de la police principale du texte, préchargé par la mise en page. */
    public static function preloadFont(?array $theme = null): ?string
    {
        $theme ??= self::current();
        $font = ($theme['polices'] ?? self::POLICES)[$theme['police_texte']] ?? self::POLICES['systeme'];
        if (isset($font['fichier'])) {
            return Storage::disk('public')->url($font['fichier']);
        }

        return $font['nom'] ? Assets::url("fonts/{$theme['police_texte']}-latin.woff2") : null;
    }
}
