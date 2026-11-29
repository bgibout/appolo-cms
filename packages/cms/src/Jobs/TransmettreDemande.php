<?php

namespace Appolo\Cms\Jobs;

use Appolo\Cms\Gestion\GestionLeads;
use Appolo\Cms\Mail\DemandeRecue;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Support\Integrations;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Transmet une demande après la réponse au visiteur : d'abord à APPOLO Gestion, qui crée l'opportunité
 * et prévient l'équipe ; l'e-mail de secours ne part que si Gestion n'est pas configuré ou n'a pas pris
 * la demande, pour qu'aucune demande ne se perde. Les envois refusés repartent avec site:renvoyer-demandes.
 */
class TransmettreDemande implements ShouldQueue
{
    use Queueable;

    public function __construct(public Demande $demande) {}

    public function handle(GestionLeads $gestion): void
    {
        if ($gestion->push($this->demande)) {
            return;
        }

        try {
            Mail::to(Integrations::destinataires())->send(new DemandeRecue($this->demande));
        } catch (\Throwable $e) {
            // La demande reste enregistrée et visible dans l'admin du site.
            Log::error('E-mail de secours de la demande impossible', ['id' => $this->demande->id, 'erreur' => $e->getMessage()]);
        }
    }
}
