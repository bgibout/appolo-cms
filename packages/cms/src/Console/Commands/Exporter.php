<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Models\Setting;
use Appolo\Cms\Paquet\Exporteur;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Fabrique le paquet du site (format appolo-cms/1) : contenus, menus, redirections, réglages, thème et médias. */
class Exporter extends Command
{
    protected $signature = 'cms:exporter {fichier? : chemin du paquet (par défaut dans storage/app/paquets, au nom du site et à la date)}';

    protected $description = 'Exporte le site dans un paquet de site (.cmspack.zip)';

    public function handle(Exporteur $exporteur): int
    {
        $fichier = $this->argument('fichier') ?: storage_path('app/paquets/'.Str::slug(Setting::siteName()).'-'.now()->format('Y-m-d-His').'.cmspack.zip');
        @mkdir(dirname($fichier), 0775, true);
        $manifeste = $exporteur->exporter($fichier);
        $c = $manifeste['contenus'];
        $this->info("Paquet écrit : $fichier");
        $this->line("{$c['pages']} page(s), {$c['guides']} guide(s), {$c['realisations']} réalisation(s), ".(($c['produits'] ?? 0) ? "{$c['produits']} fiche(s) produit, " : '')."{$c['medias']} média(s), ".count($manifeste['fichiers']).' fichier(s), '.round(filesize($fichier) / 1024).' Ko.');
        foreach ($manifeste['references_perdues'] as $perdue) {
            $this->warn("Référence vers un contenu supprimé, laissée de côté : $perdue");
        }

        return self::SUCCESS;
    }
}
