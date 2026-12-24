<?php

namespace Appolo\Cms\Models;

use Appolo\Cms\Casts\BlocksCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Guide pratique (ou actualité) publié dans /guides/{slug}, ou à l'adresse réglée pour la rubrique. Rédigé en blocs (mêmes blocs que les pages), avec une catégorie,
 * un chapô qui répond directement à la question du titre, une FAQ (balisée FAQPage) et la publication programmée.
 */
class Guide extends Model
{
    /**
     * Catégories des guides, réglées dans l'admin (Configuration › Rubriques › Guides).
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        $categories = [];
        foreach ((array) Setting::get('guides_categories') as $row) {
            if (filled($row['cle'] ?? null) && filled($row['libelle'] ?? null)) {
                $categories[$row['cle']] = $row['libelle'];
            }
        }

        return $categories ?: ['conseils' => 'Conseils'];
    }

    /** Auteur affiché quand le guide n'en a pas : réglage, sinon « L'équipe {nom du site} ». */
    public static function defaultAuthor(): string
    {
        return (string) (Setting::get('guides_auteur') ?: 'L\'équipe '.Setting::siteName());
    }

    protected $fillable = ['title', 'slug', 'categorie', 'chapo', 'cover_media', 'author', 'blocks', 'faq', 'status', 'published_at', 'seo'];

    protected function casts(): array
    {
        return ['blocks' => BlocksCast::class, 'faq' => 'array', 'seo' => 'array', 'published_at' => 'datetime', 'cover_media' => 'integer'];
    }

    protected static function booted(): void
    {
        // Une date de publication est gardée pour l'affichage (« Publié le ») et le tri.
        static::saving(function (Guide $guide) {
            if ($guide->status === 'publiee' && ! $guide->published_at) {
                $guide->published_at = now();
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', ['publiee', 'programmee'])->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return in_array($this->status, ['publiee', 'programmee'], true) && $this->published_at?->isPast();
    }

    public function path(): string
    {
        return self::racine().'/'.$this->slug;
    }

    /** Adresse de la rubrique (Configuration › Rubriques › Guides), « /guides » par défaut. */
    public static function racine(): string
    {
        $chemin = trim((string) Setting::get('guides_chemin'), '/');

        return '/'.(preg_match('/^[a-z0-9-]+$/', $chemin) ? $chemin : 'guides');
    }

    /** Pages en ligne rangées directement sous la rubrique (« /guides/tutos »), proposées avec ses catégories. */
    public static function pagesRangees(): Collection
    {
        return Page::published()->where('path', 'like', self::racine().'/%')->where('path', 'not like', self::racine().'/%/%')->orderBy('path')->get();
    }

    /** Nom de la rubrique, dans le fil d'Ariane et les liens. */
    public static function rubrique(): string
    {
        return (string) (Setting::get('guides_nom') ?: 'Guides');
    }

    /** « Tous les guides », ou « Tout voir : Actualités » quand la rubrique porte un autre nom (ni genre ni accord à deviner). */
    public static function toutVoir(): string
    {
        return self::rubrique() === 'Guides' ? 'Tous les guides' : 'Tout voir : '.self::rubrique();
    }

    public function url(): string
    {
        return url($this->path());
    }

    public function categorieLabel(): string
    {
        return self::categories()[$this->categorie] ?? $this->categorie;
    }

    public function authorName(): string
    {
        return filled($this->author) ? $this->author : self::defaultAuthor();
    }

    public function seo(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->seo ?? [], $key, $default);
    }

    /** Questions et réponses non vides de la FAQ du guide. */
    public function questions(): array
    {
        return array_values(array_filter($this->faq ?? [], fn ($q) => filled($q['question'] ?? null) && filled($q['reponse'] ?? null)));
    }

    /** Blocs à afficher maintenant (mêmes règles que les pages : masquage, dates d'affichage). */
    public function visibleBlocks(): array
    {
        return Page::filterVisible($this->blocks ?? []);
    }

    /** Premier paragraphe de texte de l'article, pour la carte d'un article sans chapô. */
    public function debut(): string
    {
        foreach ($this->blocks ?? [] as $bloc) {
            if (($bloc['type'] ?? null) === 'texte' && preg_match_all('#<p\b[^>]*>(.*?)</p>#s', (string) ($bloc['data']['contenu'] ?? ''), $trouves)) {
                foreach ($trouves[1] as $paragraphe) {
                    $texte = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($paragraphe), ENT_QUOTES | ENT_HTML5)));
                    if (mb_strlen($texte) > 60) {
                        return $texte;
                    }
                }
            }
        }

        return '';
    }

    /** Durée de lecture estimée, à 220 mots par minute. */
    public function readingMinutes(): int
    {
        $text = $this->chapo.' '.collect($this->blocks ?? [])->map(fn ($b) => strip_tags(json_encode($b['data'] ?? [], JSON_UNESCAPED_UNICODE)))->join(' ')
            .' '.collect($this->questions())->map(fn ($q) => $q['question'].' '.$q['reponse'])->join(' ');

        return max(1, (int) round(str_word_count(Str::ascii($text)) / 220));
    }

    /** @return Collection<int, Guide> Guides publiés de la même catégorie d'abord, puis les plus récents. */
    public function related(int $limit = 3): Collection
    {
        return self::published()->whereKeyNot($this->getKey())->latest('published_at')->get()
            ->sortByDesc(fn (Guide $g) => $g->categorie === $this->categorie ? 1 : 0)->take($limit)->values();
    }
}
