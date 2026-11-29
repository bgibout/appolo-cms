<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Gestion\EnvoiAppli;
use Appolo\Cms\Gestion\GestionLeads;
use Appolo\Cms\Models\Demande;
use Illuminate\Console\Command;

/**
 * Renvoie vers APPOLO Gestion et vers l'application reliée les demandes qu'ils n'ont pas prises (panne, secret
 * changé…). L'e-mail de secours est déjà parti au premier essai : ici, seuls les envois sont refaits, 20 essais au plus.
 */
class RenvoyerDemandes extends Command
{
    protected $signature = 'cms:renvoyer-demandes';

    protected $description = 'Renvoie vers APPOLO Gestion et l\'application reliée les demandes du site qui n\'y sont pas encore';

    public function handle(GestionLeads $gestion, EnvoiAppli $appli): int
    {
        if (! $gestion->configured() && ! $appli->configured()) {
            $this->warn('Ni APPOLO Gestion ni application reliée configurés (Configuration › Formulaires et liaisons).');

            return self::SUCCESS;
        }

        if ($gestion->configured()) {
            $pending = Demande::query()
                ->where(fn ($q) => $q->whereIn('gestion_status', ['echec', 'non-configure'])->orWhereNull('gestion_status'))
                ->where('gestion_attempts', '<', 20)
                ->where('created_at', '<', now()->subMinute())
                ->orderBy('id')
                ->get();
            $sent = $pending->filter(fn (Demande $d) => $gestion->push($d))->count();
            $this->info("APPOLO Gestion : {$sent} demande(s) envoyée(s) sur {$pending->count()}.");
        }

        if ($appli->configured()) {
            // Seulement les demandes déjà proposées à l'appli (échec) : une appli reliée après coup ne reçoit pas l'historique.
            $pending = Demande::query()
                ->where('appli_status', 'echec')
                ->where('appli_attempts', '<', 20)
                ->where('created_at', '<', now()->subMinute())
                ->orderBy('id')
                ->get();
            $sent = $pending->filter(fn (Demande $d) => $appli->push($d))->count();
            $this->info("Application reliée : {$sent} demande(s) envoyée(s) sur {$pending->count()}.");
        }

        return self::SUCCESS;
    }
}
