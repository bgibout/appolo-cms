<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Support\Assets as CmsAssets;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Copie les feuilles, polices et scripts du paquet dans public/vendor/cms (remplace la version précédente). */
class Assets extends Command
{
    protected $signature = 'cms:assets';

    protected $description = 'Copie les fichiers du site public fournis par APPOLO CMS dans public/vendor/cms';

    public function handle(): int
    {
        $target = public_path('vendor/cms');
        File::deleteDirectory($target);
        File::copyDirectory(CmsAssets::source(), $target);
        $this->info('Fichiers du site copiés dans public/vendor/cms.');

        return self::SUCCESS;
    }
}
