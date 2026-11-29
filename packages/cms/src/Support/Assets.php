<?php

namespace Appolo\Cms\Support;

/**
 * Feuilles, polices et scripts du site public, fournis par le paquet (resources/dist) et copiés dans
 * public/vendor/cms par `php artisan cms:assets` (lancé après chaque installation et mise à jour).
 * L'adresse porte l'empreinte du fichier : un navigateur ne garde jamais une ancienne version.
 */
class Assets
{
    public static function url(string $path): string
    {
        $file = public_path('vendor/cms/'.$path);

        return asset('vendor/cms/'.$path).(is_file($file) ? '?v='.substr(md5_file($file), 0, 10) : '');
    }

    public static function source(): string
    {
        return dirname(__DIR__, 2).'/resources/dist';
    }
}
