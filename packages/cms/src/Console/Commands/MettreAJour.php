<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Distribution\Agent;
use Appolo\Cms\Distribution\Version;
use Illuminate\Console\Command;

/** Met à jour une installation par archive (ou revient à la version précédente), avec retour arrière automatique. */
class MettreAJour extends Command
{
    protected $signature = 'cms:mettre-a-jour
        {version? : version à installer (par défaut la dernière publiée)}
        {--verifier : dire seulement ce qui est disponible}
        {--retour : revenir à la version précédente}
        {--journal : afficher les dernières opérations}
        {--simuler-echec : faire échouer le contrôle après la bascule, pour essayer le retour arrière}
        {--oui : sans question}';

    protected $description = 'Met à jour APPOLO CMS depuis une archive signée (installation releases/shared/current)';

    public function handle(): int
    {
        if ($this->option('journal')) {
            foreach (array_slice(Agent::journal(), -10) as $o) {
                $this->line(sprintf('%s  %-11s %s → %s  %-15s %ss%s', substr($o['debut'], 0, 16), $o['type'], $o['de'], $o['vers'], $o['resultat'] ?? '?', $o['duree'] ?? '?', isset($o['erreur']) ? '  · '.$o['erreur'] : ''));
            }

            return self::SUCCESS;
        }
        $agent = new Agent(sortie: fn (string $ligne) => $this->line("  $ligne"));
        try {
            if ($this->option('retour')) {
                if (! $this->option('oui') && ! $this->confirm('Revenir à la version précédente ?')) {
                    return self::SUCCESS;
                }

                return $this->resultat($agent->revenirALaPrecedente());
            }
            $etat = $agent->etat();
            $this->info("Version installée : {$etat['actuelle']} · dernière publiée : {$etat['disponible']}".($etat['nature'] ? " ({$etat['nature']})" : ' · à jour'));
            if ($this->option('verifier') || (! $etat['nature'] && ! $this->argument('version'))) {
                return self::SUCCESS;
            }
            if (! Version::parArchive()) {
                $this->error('Installation par Composer : mettre à jour avec « composer update appolo/cms ».');

                return self::FAILURE;
            }
            $cible = $this->argument('version') ?: $etat['disponible'];
            if (! $this->option('oui') && ! $this->confirm("Installer la version $cible ?")) {
                return self::SUCCESS;
            }

            return $this->resultat($agent->mettreAJour($this->argument('version'), (bool) $this->option('simuler-echec')));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function resultat(array $operation): int
    {
        $message = match ($operation['resultat']) {
            'reussie' => "Terminé : le site est en version {$operation['vers']} ({$operation['duree']} s).",
            'retour-arriere' => "Mise à jour vers {$operation['vers']} refusée par le contrôle : le site est revenu en {$operation['de']}. Motif : {$operation['erreur']}",
            default => 'Échec : '.($operation['erreur'] ?? '?'),
        };
        $operation['resultat'] === 'reussie' ? $this->info($message) : $this->error($message);

        return $operation['resultat'] === 'reussie' ? self::SUCCESS : self::FAILURE;
    }
}
