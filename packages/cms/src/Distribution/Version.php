<?php

namespace Appolo\Cms\Distribution;

use Appolo\Cms\Paquet\Prerequis;
use Composer\InstalledVersions;

/**
 * Version du CMS installé. Une installation par archive porte un fichier VERSION à sa racine (écrit à la construction) ;
 * une installation par Composer (poste de développement, dépôt d'un site) prend la version du paquet.
 */
class Version
{
    public static function actuelle(): string
    {
        $fichier = base_path('VERSION');

        if (is_file($fichier)) {
            return trim((string) file_get_contents($fichier));
        }
        try {
            return (string) (InstalledVersions::getPrettyVersion(Prerequis::PAQUET_CMS) ?? 'inconnue');
        } catch (\Throwable) {
            return 'inconnue';
        }
    }

    /** Installée depuis une archive signée (releases/, shared/, current) : c'est l'agent qui la met à jour. */
    public static function parArchive(): bool
    {
        return is_file(base_path('VERSION'));
    }

    /** Version publiée « x.y.z » (sans préfixe), ou null pour une version de développement. */
    public static function normaliser(string $version): ?string
    {
        return preg_match('/^v?(\d+\.\d+\.\d+)$/', trim($version), $m) ? $m[1] : null;
    }

    /** « correctif » (x.y.Z), « mineure » (x.Y.0), « majeure » (X.0.0), ou null si $cible n'est pas plus récente. */
    public static function nature(string $actuelle, string $cible): ?string
    {
        $a = self::normaliser($actuelle);
        $c = self::normaliser($cible);
        if (! $c || ($a && version_compare($c, $a, '<='))) {
            return null;
        }
        if (! $a) {
            return 'majeure';
        }
        [$a1, $a2] = explode('.', $a);
        [$c1, $c2] = explode('.', $c);

        return $c1 !== $a1 ? 'majeure' : ($c2 !== $a2 ? 'mineure' : 'correctif');
    }
}
