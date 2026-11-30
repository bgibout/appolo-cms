<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Conversion\Convertisseur;
use Illuminate\Console\Command;
use Throwable;

/**
 * Convertit un ancien site de la famille irisv2-site (IrisPlay, Concours, OSCAR) en paquet de site appolo-cms/1,
 * à importer ensuite dans le nouveau site (Administration › Paquet de site, ou cms:importer). Ne touche ni à l'ancien
 * site ni au site courant. Les compléments propres au site restent hors de git, à côté de ses données.
 */
class Convertir extends Command
{
    protected $signature = 'cms:convertir {base : base SQLite de l\'ancien site (database/database.sqlite)}
        {sortie : paquet à écrire (.cmspack.zip)}
        {--stockage= : dossier storage/app/public de l\'ancien site (fichiers des médias)}
        {--complements= : fichier JSON des compléments (nom, logo, thème, catégories, blocs renommés…)}';

    protected $description = 'Convertit un ancien site irisv2-site en paquet de site (.cmspack.zip)';

    public function handle(): int
    {
        $complements = [];
        $dossier = null;
        if ($fichier = $this->option('complements')) {
            $complements = json_decode((string) @file_get_contents($fichier), true);
            if (! is_array($complements)) {
                $this->error("Compléments illisibles (JSON attendu) : $fichier");

                return self::FAILURE;
            }
            $dossier = dirname(realpath($fichier));
        }
        try {
            ['manifeste' => $m, 'rapport' => $r] = (new Convertisseur((string) $this->argument('base'), $this->option('stockage') ?: null, $complements, $dossier))
                ->convertir((string) $this->argument('sortie'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $c = $m['contenus'];
        $this->info('Paquet écrit : '.$this->argument('sortie'));
        $this->line("{$c['pages']} page(s), {$c['guides']} guide(s), {$c['medias']} média(s), ".count($m['fichiers']).' fichier(s).');
        foreach ($r['lignes'] as $table => $n) {
            $this->line("  $table : $n ligne(s)");
        }
        $this->line('Compléments appliqués : '.($r['complements'] ? implode(', ', $r['complements']) : 'aucun'));
        foreach ($r['blocs_renommes'] as $quoi => $n) {
            $this->line("Bloc renommé $quoi : $n fois");
        }
        foreach ($r['blocs_completes'] as $quoi => $cles) {
            $this->line("  Bloc complété : $quoi : ".implode(', ', $cles));
        }
        foreach ($r['blocs_retires'] as $type => $ou) {
            $this->line("Bloc retiré « $type » : ".implode(', ', array_unique($ou)));
        }
        foreach ($r['blocs_inconnus'] as $type => $ou) {
            $this->warn("Bloc inconnu du CMS « $type » (l'import sera refusé : le renommer ou le retirer dans les compléments, \"blocs\") : ".implode(', ', array_unique($ou)));
        }
        foreach ($r['tables_ignorees'] as $t) {
            $this->warn("Table laissée de côté : $t");
        }
        foreach ($r['colonnes_ignorees'] as $t => $cols) {
            $this->warn("Colonnes laissées de côté dans $t : ".implode(', ', $cols));
        }
        foreach ($r['reglages_ignores'] as $k) {
            $this->warn("Réglage inconnu du CMS, laissé de côté : $k");
        }
        foreach ($r['medias_sans_fichier'] as $x) {
            $this->warn("Média sans fichier : $x");
        }
        foreach ($m['references_perdues'] as $x) {
            $this->warn("Référence vers un contenu absent : $x");
        }

        return self::SUCCESS;
    }
}
