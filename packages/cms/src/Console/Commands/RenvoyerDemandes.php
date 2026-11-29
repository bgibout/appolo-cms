<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Gestion\GestionLeads;
use Appolo\Cms\Models\Demande;
use Illuminate\Console\Command;

/**
 * Renvoie vers APPOLO Gestion les demandes qu'il n'a pas prises (Gestion en panne, secret changé…).
 * L'e-mail de secours est déjà parti au premier essai : ici, seul l'envoi vers Gestion est refait.
 */
class RenvoyerDemandes extends Command
{
    protected $signature = 'cms:renvoyer-demandes';

    protected $description = 'Renvoie vers APPOLO Gestion les demandes du site qui n\'y sont pas encore';

    public function handle(GestionLeads $gestion): int
    {
        if (! $gestion->configured()) {
            $this->warn('APPOLO Gestion n\'est pas configuré (GESTION_LEADS_URL, GESTION_LEADS_SECRET).');

            return self::SUCCESS;
        }

        $pending = Demande::query()
            ->where(fn ($q) => $q->whereIn('gestion_status', ['echec', 'non-configure'])->orWhereNull('gestion_status'))
            ->where('gestion_attempts', '<', 20)
            ->where('created_at', '<', now()->subMinute())
            ->orderBy('id')
            ->get();

        $sent = $pending->filter(fn (Demande $d) => $gestion->push($d))->count();
        $this->info("{$sent} demande(s) envoyée(s) sur {$pending->count()}.");

        return self::SUCCESS;
    }
}
