<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Diagnostic d'un site demandé par un visiteur (bloc « Diagnostic offert ») : l'analyse tourne après la réponse
 * (Jobs\LancerDiagnostic), le résultat s'affiche sur /diagnostic/resultat/{uuid} et part par e-mail ; la demande
 * correspondante va dans APPOLO Gestion. Gardé douze mois (page Confidentialité), puis supprimé par model:prune.
 */
class Diagnostic extends Model
{
    use Prunable;

    public const STATUTS = ['en-cours' => 'En cours', 'termine' => 'Terminé', 'echec' => 'Site injoignable'];

    /** Au-delà, une analyse restée « en cours » est considérée comme interrompue. */
    public const DUREE_MAXIMALE = 180;

    protected $guarded = ['id', 'uuid'];

    protected function casts(): array
    {
        return ['resultats' => 'array', 'score' => 'integer', 'termine_le' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $d) => $d->uuid ??= (string) Str::uuid());
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYear());
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function lien(): string
    {
        return route('diagnostics.show', $this->uuid);
    }

    public function enCours(): bool
    {
        return $this->statut === 'en-cours' && $this->created_at?->gt(now()->subSeconds(self::DUREE_MAXIMALE));
    }

    /** Adresse affichée, sans protocole ni barre finale : « www.exemple.fr ». */
    public function site(): string
    {
        return rtrim((string) preg_replace('~^https?://~', '', (string) ($this->url_finale ?: $this->url)), '/');
    }

    /** @return list<array<string, mixed>> contrôles, dans l'ordre d'affichage */
    public function controles(): array
    {
        return array_values((array) ($this->resultats['controles'] ?? []));
    }

    /** @return list<array<string, mixed>> les trois points à corriger en premier */
    public function priorites(): array
    {
        return array_values((array) ($this->resultats['priorites'] ?? []));
    }

    /** Verdict court sous le score. */
    public function verdict(): string
    {
        return match (true) {
            $this->score === null => 'Analyse incomplète',
            $this->score >= 85 => 'Bon état général',
            $this->score >= 60 => 'À améliorer',
            default => 'À reprendre en priorité',
        };
    }

    public function aCorriger(): int
    {
        return collect($this->controles())->whereIn('statut', ['late', 'soon'])->count();
    }
}
