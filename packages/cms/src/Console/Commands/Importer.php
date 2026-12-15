<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Paquet\PaquetDeSite;
use Appolo\Cms\Paquet\Prerequis;
use Appolo\Cms\Paquet\Simulation;
use Illuminate\Console\Command;

/**
 * Importe un paquet de site, toujours après une simulation affichée. --simuler s'arrête là. En mise à jour, --choix
 * s'applique à tous les contenus (remplacer, ajouter, ignorer) ; le choix contenu par contenu se fait dans l'admin.
 */
class Importer extends Command
{
    protected $signature = 'cms:importer {fichier : paquet .cmspack.zip}
        {--mode=mise-a-jour : installation, mise-a-jour ou remplacement}
        {--choix= : en mise à jour, remplacer, ajouter (par défaut) ou ignorer pour tous les contenus}
        {--simuler : affiche la simulation sans rien importer}
        {--oui : importe sans demander de confirmation}';

    protected $description = 'Importe un paquet de site (simulation d\'abord)';

    public function handle(): int
    {
        $fichier = (string) $this->argument('fichier');
        if (! is_file($fichier)) {
            $this->error("Fichier introuvable : $fichier");

            return self::FAILURE;
        }
        try {
            $journal = PaquetDeSite::preparer($fichier, basename($fichier), (string) $this->option('mode'));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $sim = $journal->simulation;
        $this->afficher($sim);

        if ($sim['bloquants']) {
            foreach ($sim['bloquants'] as $b) {
                $this->error($b);
            }
            $journal->update(['statut' => 'echec', 'erreur' => implode("\n", $sim['bloquants'])]);

            return self::FAILURE;
        }
        if ($this->option('simuler')) {
            $this->info("Simulation seulement (import n° {$journal->id}) : rien n'a été modifié.");

            return self::SUCCESS;
        }
        if (! $this->option('oui') && ! $this->confirm('Importer ce paquet ?', false)) {
            $this->line('Import abandonné : rien n\'a été modifié.');

            return self::SUCCESS;
        }

        $choix = filled($this->option('choix')) ? Simulation::choixParDefaut($sim, (string) $this->option('choix')) : [];
        try {
            $journal = PaquetDeSite::importer($journal, $choix);
        } catch (\Throwable $e) {
            $this->error('Import interrompu, rien n\'a été modifié : '.$e->getMessage());

            return self::FAILURE;
        }
        foreach ($journal->resultat['compte'] ?? [] as $quoi => $n) {
            $this->line("  $quoi : $n");
        }
        foreach ($journal->resultat['avertissements'] ?? [] as $a) {
            $this->warn($a);
        }
        $this->info("Import n° {$journal->id} terminé. Pour l'annuler : php artisan cms:annuler-import {$journal->id}");

        return self::SUCCESS;
    }

    private function afficher(array $sim): void
    {
        $this->line('Mode : '.Simulation::MODES[$sim['mode']].' · paquet de « '.($sim['manifeste']['site'] ?? '?').' » du '.substr((string) ($sim['manifeste']['cree_le'] ?? ''), 0, 10));
        $this->newLine();
        $this->line('<options=bold>Prérequis</>');
        foreach ($sim['prerequis'] ?? [] as $p) {
            $this->line('  '.str_pad(Prerequis::ETATS[$p['etat']] ?? $p['etat'], 22).' '.$p['quoi'].' · demandé : '.$p['requis'].' · ici : '.$p['ici']);
        }
        foreach ($sim['commandes'] ?? [] as $c) {
            $this->line("  à lancer d'abord : <comment>$c</comment>");
        }
        foreach (['pages' => 'Pages', 'guides' => 'Guides', 'realisations' => 'Réalisations', 'categories' => 'Catégories de la boutique', 'produits' => 'Fiches produits', 'medias' => 'Médias', 'menus' => 'Menus', 'redirections' => 'Redirections'] as $groupe => $titre) {
            $lignes = array_filter($sim[$groupe] ?? [], fn ($l) => $l['etat'] !== 'identique');
            $identiques = count($sim[$groupe] ?? []) - count($lignes);
            $this->newLine();
            $this->line("<options=bold>$titre</> ".($identiques ? "($identiques identique(s))" : ''));
            foreach ($lignes as $l) {
                $this->line('  '.str_pad(Simulation::ETATS[$l['etat']], 18).' '.$l['cle'].($l['titre'] !== $l['cle'] ? ' · '.$l['titre'] : ''));
                foreach ($l['blocs'] ?? [] as $b) {
                    $this->line("      bloc {$b['rang']} ({$b['type']}) : {$b['etat']}".($b['champs'] ? ' · '.implode(', ', $b['champs']) : ''));
                }
                if (! empty($l['champs'])) {
                    $this->line('      champs : '.implode(', ', $l['champs']));
                }
            }
        }
        $this->newLine();
        $this->line('Réglages : '.($sim['reglages']['cles'] ? implode(', ', $sim['reglages']['cles']) : 'identiques').' · Thème : '.Simulation::ETATS[$sim['theme']['etat']]);
        foreach ($sim['avertissements'] as $a) {
            $this->warn($a);
        }
    }
}
