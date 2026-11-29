<?php

namespace Appolo\Cms\Models;

use Appolo\Cms\Casts\BlocksCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Page du site composée de blocs (voir app/Blocks). Son adresse complète (path) suit sa page parente :
 * un changement d'adresse crée les redirections 301 de la page et de ses sous-pages.
 * Chaque enregistrement qui modifie le contenu garde une révision (les 20 dernières).
 */
class Page extends Model
{
    public const STATUSES = ['brouillon' => 'Brouillon', 'publiee' => 'Publiée', 'programmee' => 'Publication programmée'];

    public const MAX_REVISIONS = 20;

    /** Champs repris dans une révision et restaurés avec elle. */
    public const VERSIONED = ['title', 'slug', 'parent_id', 'status', 'published_at', 'blocks', 'seo'];

    protected $fillable = ['parent_id', 'title', 'slug', 'is_home', 'status', 'published_at', 'blocks', 'seo', 'updated_by'];

    protected function casts(): array
    {
        return [
            'is_home' => 'boolean',
            'published_at' => 'datetime',
            'blocks' => BlocksCast::class,
            'seo' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            if ($page->is_home) {
                $page->slug = null;
                $page->parent_id = null;
                // Une seule page d'accueil : la précédente redevient une page ordinaire, à /accueil-precedent.
                Page::where('is_home', true)->whereKeyNot($page->id ?? 0)->get()
                    ->each(fn (Page $old) => $old->forceFill(['is_home' => false, 'slug' => 'accueil-precedent'])->save());
            }
            $page->path = $page->computePath();
            if (auth()->id()) {
                $page->updated_by = auth()->id();
            }
        });

        static::saved(function (Page $page): void {
            // Dans « saved », l'état d'origine n'est pas encore resynchronisé : pas d'id d'origine = création.
            $created = $page->getOriginal('id') === null;
            if (! $created && $page->wasChanged('path')) {
                Redirect::record((string) $page->getOriginal('path'), $page->path);
                // Les sous-pages suivent : leur nouvelle adresse est recalculée (et redirigée) à l'enregistrement.
                $page->children()->each(fn (Page $child) => $child->save());
            }
            Redirect::forget($page->path); // une page publiée à cette adresse remplace une ancienne redirection

            if ($created || $page->wasChanged(self::VERSIONED)) {
                $page->keepRevision();
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class)->latest('id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function computePath(): string
    {
        if ($this->is_home) {
            return '/';
        }
        $parent = $this->parent_id ? Page::find($this->parent_id) : null;
        $base = $parent && ! $parent->is_home ? rtrim($parent->computePath(), '/') : '';

        return $base.'/'.trim((string) $this->slug, '/');
    }

    /** En ligne : publiée, ou programmée et dont l'heure est passée. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('status', 'publiee')
            ->orWhere(fn (Builder $q) => $q->where('status', 'programmee')->where('published_at', '<=', now())));
    }

    public function isPublished(): bool
    {
        return $this->status === 'publiee' || ($this->status === 'programmee' && $this->published_at?->isPast());
    }

    public function url(): string
    {
        return url($this->path);
    }

    public function seo(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->seo ?? [], $key, $default);
    }

    /** Blocs à afficher maintenant : ni masqués, ni hors de leurs dates d'affichage. */
    public function visibleBlocks(): array
    {
        return self::filterVisible($this->blocks ?? []);
    }

    /** Règle commune aux pages et aux guides. */
    public static function filterVisible(array $blocks): array
    {
        return array_values(array_filter($blocks, function (array $block): bool {
            $options = $block['data']['options'] ?? [];
            if (! empty($options['masque'])) {
                return false;
            }
            $today = now()->toDateString();
            if (! empty($options['visible_du']) && $today < substr($options['visible_du'], 0, 10)) {
                return false;
            }

            return empty($options['visible_au']) || $today <= substr($options['visible_au'], 0, 10);
        }));
    }

    public function keepRevision(): void
    {
        $this->revisions()->create([
            'user_id' => auth()->id(),
            'data' => Arr::only($this->attributesToArray(), self::VERSIONED),
            'created_at' => now(),
        ]);

        $keep = $this->revisions()->limit(self::MAX_REVISIONS)->pluck('id');
        $this->revisions()->getQuery()->whereNotIn('id', $keep)->delete();
    }

    public function restore(PageRevision $revision): void
    {
        $this->fill(Arr::only($revision->data, self::VERSIONED))->save();
    }

    /** Copie en brouillon, pour réutiliser une page comme gabarit (une page secteur, par exemple). */
    public function duplicate(): Page
    {
        return DB::transaction(function (): Page {
            $slug = ($this->slug ?: 'accueil').'-copie';
            $n = 1;
            while (Page::where('parent_id', $this->parent_id)->where('slug', $slug)->exists()) {
                $slug = ($this->slug ?: 'accueil').'-copie-'.++$n;
            }

            return Page::create([
                'parent_id' => $this->parent_id,
                'title' => $this->title.' (copie)',
                'slug' => $slug,
                'status' => 'brouillon',
                'blocks' => $this->blocks,
                'seo' => $this->seo,
            ]);
        });
    }

    /** Adresse de la page de confidentialité publiée (« /confidentialite » ou « /politique-de-confidentialite »), pour les formulaires. */
    public static function lienConfidentialite(): string
    {
        return static::published()->whereIn('path', ['/confidentialite', '/politique-de-confidentialite', '/donnees-personnelles'])
            ->orderByRaw("path = '/confidentialite' desc")->value('path') ?? '/confidentialite';
    }
}
