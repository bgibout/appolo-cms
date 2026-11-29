<?php

namespace Appolo\Cms\Models;

use Appolo\Cms\Casts\BlocksCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Réalisation (projet du portfolio) publiée dans /realisations/{slug}. Rédigée en blocs comme les pages, avec
 * le client, l'année, les services concernés (réglés dans Configuration › Rubriques › Réalisations), l'équipe, les outils et le lien
 * vers le projet en ligne. La rubrique ne s'affiche que si elle est activée dans les réglages.
 */
class Realisation extends Model
{
    /** Module activé pour cette installation (Configuration › Modules). */
    public static function active(): bool
    {
        return (bool) Setting::get('realisations_actives');
    }

    /**
     * Services proposés par le site, qui servent de filtres dans la liste.
     *
     * @return array<string, string>
     */
    public static function services(): array
    {
        $services = [];
        foreach ((array) Setting::get('realisations_services') as $row) {
            if (filled($row['cle'] ?? null) && filled($row['libelle'] ?? null)) {
                $services[$row['cle']] = $row['libelle'];
            }
        }

        return $services;
    }

    protected $fillable = ['title', 'slug', 'client', 'annee', 'services', 'chapo', 'cover_media', 'lien', 'equipe', 'outils', 'blocks', 'en_avant', 'status', 'published_at', 'seo'];

    protected function casts(): array
    {
        return ['blocks' => BlocksCast::class, 'services' => 'array', 'equipe' => 'array', 'outils' => 'array', 'seo' => 'array',
            'published_at' => 'datetime', 'cover_media' => 'integer', 'annee' => 'integer', 'en_avant' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Realisation $realisation) {
            if ($realisation->status === 'publiee' && ! $realisation->published_at) {
                $realisation->published_at = now();
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', ['publiee', 'programmee'])->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Ordre d'affichage : réalisations mises en avant, puis les plus récentes. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('en_avant')->orderByDesc('published_at');
    }

    public function isPublished(): bool
    {
        return in_array($this->status, ['publiee', 'programmee'], true) && $this->published_at?->isPast();
    }

    public function path(): string
    {
        return '/realisations/'.$this->slug;
    }

    public function url(): string
    {
        return url($this->path());
    }

    /** @return list<string> libellés des services de la réalisation, dans l'ordre des réglages */
    public function serviceLabels(): array
    {
        return array_values(array_intersect_key(self::services(), array_flip((array) $this->services)));
    }

    /** @return list<array{nom: string, role: ?string}> */
    public function membres(): array
    {
        return array_values(array_filter((array) $this->equipe, fn ($m) => filled($m['nom'] ?? null)));
    }

    /** @return list<string> */
    public function outilsListe(): array
    {
        return array_values(array_filter((array) $this->outils, 'filled'));
    }

    public function seo(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->seo ?? [], $key, $default);
    }

    public function visibleBlocks(): array
    {
        return Page::filterVisible($this->blocks ?? []);
    }

    /** @return Collection<int, Realisation> Réalisations publiées partageant un service d'abord, puis les autres. */
    public function related(int $limit = 3): Collection
    {
        $services = (array) $this->services;

        return self::published()->whereKeyNot($this->getKey())->ordered()->get()
            ->sortByDesc(fn (Realisation $r) => count(array_intersect($services, (array) $r->services)))->take($limit)->values();
    }
}
