<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Models\PaquetImport;
use Appolo\Cms\Paquet\PaquetDeSite;
use Illuminate\Console\Command;

/** Annule le dernier import de paquet appliqué : le site revient à son état d'avant. */
class AnnulerImport extends Command
{
    protected $signature = 'cms:annuler-import {id? : numéro de l\'import (par défaut le dernier appliqué)} {--oui : sans confirmation}';

    protected $description = 'Annule le dernier import de paquet de site';

    public function handle(): int
    {
        $journal = $this->argument('id') ? PaquetImport::find($this->argument('id')) : PaquetImport::where('statut', 'applique')->latest('id')->first();
        if (! $journal) {
            $this->error('Aucun import à annuler.');

            return self::FAILURE;
        }
        if (! $this->option('oui') && ! $this->confirm("Annuler l'import n° {$journal->id} ({$journal->fichier_nom}, {$journal->applique_le?->format('d/m/Y H:i')}) ?", false)) {
            return self::SUCCESS;
        }
        try {
            PaquetDeSite::annuler($journal);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Import n° {$journal->id} annulé : le site est revenu à son état d'avant.");

        return self::SUCCESS;
    }
}
