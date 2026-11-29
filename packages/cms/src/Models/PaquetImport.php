<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un import de paquet de site : le fichier reçu (storage/app/paquets/{id}/), le mode, la simulation, les choix, puis
 * les opérations faites et leur état d'avant, qui permettent d'annuler l'import entier.
 */
class PaquetImport extends Model
{
    public const STATUTS = ['simule' => 'Simulé', 'applique' => 'Importé', 'annule' => 'Annulé', 'echec' => 'Échec'];

    protected $fillable = ['user_id', 'fichier_nom', 'chemin', 'mode', 'choix', 'simulation', 'operations', 'resultat', 'statut', 'erreur', 'applique_le', 'annule_le'];

    protected function casts(): array
    {
        return ['choix' => 'array', 'simulation' => 'array', 'operations' => 'array', 'resultat' => 'array', 'applique_le' => 'datetime', 'annule_le' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Dossier de travail de l'import, sur le disque local (paquet reçu, fichiers remplacés gardés pour l'annulation). */
    public function dossier(): string
    {
        return 'paquets/'.$this->id;
    }

    /** Seul le dernier import appliqué peut être annulé : les suivants pourraient dépendre de lui. */
    public function annulable(): bool
    {
        return $this->statut === 'applique' && ! self::query()->where('statut', 'applique')->where('id', '>', $this->id)->exists();
    }
}
