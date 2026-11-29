<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * Demande de démo ou de devis envoyée depuis le site. Elle est gardée trois ans après sa création
 * (page Confidentialité), puis supprimée par « php artisan model:prune ».
 */
class Demande extends Model
{
    use Prunable;

    public const TYPES = ['demo' => 'Démo', 'devis' => 'Devis'];

    public const STATUTS = ['nouvelle' => 'Nouvelle', 'en-cours' => 'En cours', 'traitee' => 'Traitée', 'sans-suite' => 'Sans suite'];

    public const GESTION = ['envoyee' => 'Dans Gestion', 'echec' => 'En attente (échec)', 'non-configure' => 'Gestion non configuré'];

    protected $guarded = ['id', 'statut', 'notes', 'gestion_status', 'gestion_attempts', 'gestion_error', 'gestion_opportunity_id', 'gestion_sent_at'];

    protected function casts(): array
    {
        return ['details' => 'array', 'gestion_attempts' => 'integer', 'gestion_sent_at' => 'datetime'];
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYears(3));
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    /**
     * Le détail de la demande, ligne à ligne : repris dans le message envoyé à Gestion et dans l'e-mail de secours.
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        $extra = [];
        foreach ((array) $this->details as $libelle => $valeur) {
            $extra[(string) $libelle] = is_array($valeur) ? implode(', ', $valeur) : (string) $valeur;
        }

        return array_filter([
            'Fonction' => $this->fonction,
            ...$extra,
            'Page du formulaire' => $this->page_source,
            'Arrivé depuis' => $this->origine,
            'Bouton cliqué' => $this->bouton,
        ], fn ($v) => filled($v));
    }
}
