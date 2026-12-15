<?php

namespace Appolo\Cms\Paquet;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Distribution\Version;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Modules;
use Appolo\Cms\Support\Theme;
use Composer\InstalledVersions;
use ReflectionClass;

/**
 * Ce qu'un paquet exige du CMS qui le reçoit : version minimale du CMS, extensions Composer qui fournissent ses
 * blocs, blocs et version de leur schéma, modules utilisés, préréglage de thème. Écrit dans le manifeste à l'export
 * (« requis »), vérifié avant l'import : la simulation dit ce qui est prêt, ce qui s'active à l'import et ce qu'il
 * faut installer d'abord, avec la commande. L'agent de mise à jour (lot L6) s'appuiera sur la même liste.
 */
class Prerequis
{
    public const PAQUET_CMS = 'appolo/cms';

    /** Modules activables : voir Support\Modules. */
    public const MODULES = Modules::LISTE;

    public const ETATS = [
        'ok' => 'Présent',
        'a_activer' => 'Activé à l\'import',
        'a_installer' => 'À installer d\'abord',
        'a_verifier' => 'À vérifier',
    ];

    /** Section « requis » du manifeste, calculée sur le site exporté. */
    public static function pourExport(array $blocs): array
    {
        $extensions = $blocsPaquets = [];
        foreach (array_keys($blocs) as $type) {
            $paquet = ($classe = Catalogue::find((string) $type)) ? self::paquetDe($classe) : null;
            if ($paquet && $paquet !== self::PAQUET_CMS) {
                $extensions[$paquet] = self::version($paquet);
                $blocsPaquets[$type] = $paquet;
            }
        }
        ksort($extensions);
        $modules = array_keys(array_filter([
            'realisations' => Realisation::query()->exists(),
            'guides' => Guide::query()->exists(),
            'diagnostic' => array_key_exists('diagnostic', $blocs),
            'boutique' => Produit::query()->exists() || array_key_exists('produits', $blocs),
        ]));
        $theme = Setting::query()->where('key', 'theme')->value('value');

        return [
            'cms' => ['paquet' => self::PAQUET_CMS, 'version' => self::version(self::PAQUET_CMS), 'minimum' => self::minimum(self::version(self::PAQUET_CMS))],
            'php' => PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION,
            'extensions' => $extensions,
            'blocs_paquets' => $blocsPaquets,
            'modules' => $modules,
            'theme' => is_array($theme) && filled($theme['preset'] ?? null) ? ['preset' => $theme['preset']] : null,
        ];
    }

    /**
     * Vérifie un manifeste sur ce CMS.
     *
     * @return list<array{cle: string, quoi: string, requis: string, ici: string, etat: string, action: ?string}>
     */
    public static function verifier(array $manifeste): array
    {
        // Paquets d'avant la section « requis » : on se contente de la version du CMS et des blocs.
        $requis = (array) ($manifeste['requis'] ?? []) + ['cms' => ['paquet' => self::PAQUET_CMS, 'version' => $manifeste['cms'] ?? null, 'minimum' => self::minimum((string) ($manifeste['cms'] ?? ''))]];
        $lignes = [];

        $cms = (array) $requis['cms'];
        $ici = self::version(self::PAQUET_CMS);
        $lignes[] = self::comparerVersion('cms', 'CMS ('.self::PAQUET_CMS.')', self::PAQUET_CMS, (string) ($cms['version'] ?? '?'), $cms['minimum'] ?? null, $ici);

        if (filled($requis['php'] ?? null)) {
            $ok = version_compare(PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION, (string) $requis['php'], '>=');
            $lignes[] = ['cle' => 'php', 'quoi' => 'PHP', 'requis' => $requis['php'].' ou plus', 'ici' => PHP_VERSION,
                'etat' => $ok ? 'ok' : 'a_verifier', 'action' => $ok ? null : 'Le site d\'origine tournait sous PHP '.$requis['php'].' : vérifier que rien n\'en dépend.'];
        }

        foreach ((array) ($requis['extensions'] ?? []) as $paquet => $version) {
            $lignes[] = self::comparerVersion("extension:$paquet", "Extension $paquet", (string) $paquet, (string) $version, self::minimum((string) $version), self::version((string) $paquet));
        }

        foreach ((array) ($manifeste['blocs'] ?? []) as $type => $version) {
            $classe = Catalogue::find((string) $type);
            $paquet = self::extensionDuBloc((string) $type, $manifeste);
            if (! $classe) {
                $lignes[] = ['cle' => "bloc:$type", 'quoi' => "Bloc « $type »", 'requis' => 'version '.($version ?? '?'), 'ici' => 'absent', 'etat' => 'a_installer',
                    'action' => "Bloc « $type » inconnu de cette version du CMS : ".($paquet ? "installer l'extension $paquet" : 'mettre le CMS à jour').' avant d\'importer.'];
            } elseif ($version !== null && (int) $version > $classe::version()) {
                $lignes[] = ['cle' => "bloc:$type", 'quoi' => 'Bloc « '.$classe::label().' »', 'requis' => "version $version", 'ici' => 'version '.$classe::version(), 'etat' => 'a_installer',
                    'action' => 'Bloc « '.$classe::label()." » en version $version, plus récente que celle de ce CMS ({$classe::version()}) : mettez le CMS à jour d'abord."];
            }
        }

        foreach ((array) ($requis['modules'] ?? []) as $module) {
            $def = self::MODULES[$module] ?? null;
            if (! $def) {
                $lignes[] = ['cle' => "module:$module", 'quoi' => "Module « $module »", 'requis' => 'utilisé', 'ici' => 'absent', 'etat' => 'a_installer', 'action' => 'Module inconnu de cette version du CMS : mettez le CMS à jour d\'abord.'];

                continue;
            }
            $actif = Modules::actif($module);
            $lignes[] = ['cle' => "module:$module", 'quoi' => 'Module '.$def['label'], 'requis' => 'utilisé', 'ici' => $actif ? 'actif' : 'désactivé',
                'etat' => $actif ? 'ok' : 'a_activer', 'action' => $actif ? null : 'Le module sera activé par l\'import.'];
        }

        if ($preset = $requis['theme']['preset'] ?? null) {
            $connu = isset(Theme::PRESETS[$preset]);
            $lignes[] = ['cle' => 'theme', 'quoi' => 'Thème', 'requis' => 'préréglage « '.$preset.' »', 'ici' => $connu ? 'disponible' : 'absent',
                'etat' => $connu ? 'ok' : 'a_installer', 'action' => $connu ? null : 'Préréglage de thème inconnu de cette version du CMS : mettez le CMS à jour d\'abord.'];
        }

        return array_map(fn (array $l) => $l + ['commande' => null], $lignes);
    }

    /** Messages bloquants : ce qu'il faut installer avant de pouvoir importer. */
    public static function bloquants(array $lignes): array
    {
        return array_values(array_map(fn ($l) => $l['action'], array_filter($lignes, fn ($l) => $l['etat'] === 'a_installer')));
    }

    /** Commandes à lancer sur le serveur pour installer ce qui manque (code du CMS et extensions). */
    public static function commandes(array $lignes): array
    {
        $commandes = [];
        foreach ($lignes as $l) {
            if ($l['etat'] === 'a_installer' && ($l['commande'] ?? null)) {
                $commandes[] = $l['commande'];
            }
        }

        return array_values(array_unique($commandes));
    }

    /** Active les modules utilisés par le paquet ; renvoie les réglages changés (pour l'annulation). */
    public static function activerModules(array $manifeste): array
    {
        $changes = [];
        foreach ((array) ($manifeste['requis']['modules'] ?? []) as $module) {
            $reglage = self::MODULES[$module]['reglage'] ?? null;
            if ($reglage && ! Setting::get($reglage)) {
                $changes[$reglage] = Setting::query()->where('key', $reglage)->exists() ? ['existait' => true, 'avant' => Setting::get($reglage)] : ['existait' => false, 'avant' => null];
                Setting::put([$reglage => true]);
            }
        }

        return $changes;
    }

    public static function version(string $paquet): ?string
    {
        // Installation par archive : la version du CMS est celle de l'archive (fichier VERSION).
        if ($paquet === self::PAQUET_CMS && Version::parArchive()) {
            return Version::actuelle();
        }
        try {
            return InstalledVersions::isInstalled($paquet) ? (string) InstalledVersions::getPrettyVersion($paquet) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Version minimale tirée d'une version publiée (« v1.4.2 » → « 1.4.0 ») ; null pour une version de développement. */
    public static function minimum(?string $version): ?string
    {
        return $version && preg_match('/^v?(\d+)\.(\d+)(?:\.\d+)?$/', $version, $m) ? "$m[1].$m[2].0" : null;
    }

    private static function comparerVersion(string $cle, string $quoi, string $paquet, string $version, ?string $minimum, ?string $ici): array
    {
        $ligne = ['cle' => $cle, 'quoi' => $quoi, 'requis' => $minimum ? "$minimum ou plus" : $version, 'ici' => $ici ?? 'absent', 'action' => null];
        $contrainte = $minimum ? '^'.$minimum : null;
        if ($ici === null) {
            // Installation par archive : le code vient de l'archive signée, pas de Composer.
            $commande = Version::parArchive() ? null : 'composer require '.$paquet.($contrainte ? ':"'.$contrainte.'"' : '');

            return $ligne + ['etat' => 'a_installer', 'action' => "$quoi absent : ".(Version::parArchive() ? 'il doit entrer dans le CMS (archive) avant cet import.' : "à installer avant d'importer."), 'commande' => $commande];
        }
        $iciNum = self::minimum($ici) ? ltrim($ici, 'v') : null;
        if (! $minimum || ! $iciNum) {
            // Version de développement d'un côté ou de l'autre : rien à comparer, les blocs disent le reste.
            return $ligne + ['etat' => $version === $ici ? 'ok' : 'a_verifier', 'action' => $version === $ici ? null : "Version de développement : paquet fait avec $version, ce site a $ici."];
        }
        if (version_compare($iciNum, $minimum, '<')) {
            return $ligne + ['etat' => 'a_installer', 'action' => "$quoi en version $ici, le paquet demande $minimum ou plus : mettre à jour avant d'importer.", 'commande' => Version::parArchive() ? 'php artisan cms:mettre-a-jour' : 'composer update '.$paquet.' --with-dependencies'];
        }

        return $ligne + ['etat' => 'ok'];
    }

    /** Paquet Composer qui fournit une classe (le CMS ou une extension). */
    private static function paquetDe(string $classe): ?string
    {
        $fichier = (string) realpath((string) (new ReflectionClass($classe))->getFileName());
        foreach (InstalledVersions::getInstalledPackages() as $paquet) {
            $chemin = realpath((string) InstalledVersions::getInstallPath($paquet));
            if ($chemin && str_starts_with($fichier, $chemin.DIRECTORY_SEPARATOR)) {
                return $paquet;
            }
        }

        return null;
    }

    private static function extensionDuBloc(string $type, array $manifeste): ?string
    {
        $paquets = (array) ($manifeste['requis']['blocs_paquets'] ?? []);

        return $paquets[$type] ?? null;
    }
}
