<?php

namespace Appolo\Cms\Models;

use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Casts\BlocksCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Fiche produit de la boutique (/boutique/{catégorie}/{slug}) : textes, photos, caractéristiques et blocs rédigés ici,
 * reliés par le code (sku) à l'article d'APPOLO Gestion. En vente seulement si la fiche est publiée et que la gestion
 * propose l'article (« Vendu en ligne ») : prix, stock et offre avec abonnement viennent d'elle (Boutique\CatalogueGestion).
 */
class Produit extends Model
{
    protected $table = 'boutique_produits';

    protected $fillable = ['sku', 'title', 'slug', 'categorie_id', 'chapo', 'photos', 'caracteristiques', 'blocks', 'en_avant', 'ordre', 'status', 'published_at', 'seo', 'marque', 'conditionnement', 'unite', 'formules', 'options'];

    protected function casts(): array
    {
        return ['blocks' => BlocksCast::class, 'photos' => 'array', 'caracteristiques' => 'array', 'seo' => 'array',
            'published_at' => 'datetime', 'categorie_id' => 'integer', 'ordre' => 'integer', 'en_avant' => 'boolean',
            'formules' => 'array', 'options' => 'array', 'conditionnement' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Produit $produit) {
            if ($produit->status === 'publiee' && ! $produit->published_at) {
                $produit->published_at = now();
            }
            $produit->sku = trim((string) $produit->sku);
        });
    }

    /** Module activé pour cette installation (Configuration › Modules). */
    public static function active(): bool
    {
        return (bool) Setting::get('boutique_active');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(ProduitCategorie::class, 'categorie_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', ['publiee', 'programmee'])->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereHas('categorie', fn (Builder $q) => $q->where('active', true));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('en_avant')->orderBy('ordre')->orderBy('title');
    }

    /**
     * Fiches en vente : publiées, et dont la gestion propose l'article. Gestion jamais jointe (liaison à régler) :
     * aucune ; gestion muette : la dernière liste connue.
     *
     * @return Collection<int, Produit>
     */
    public static function enVente(?Builder $query = null): Collection
    {
        $articles = CatalogueGestion::articles();

        return ($query ?? self::query())->published()->ordered()->with('categorie')->get()
            ->filter(fn (Produit $p) => isset($articles[$p->sku]))->values();
    }

    public function enLigne(): bool
    {
        return in_array($this->status, ['publiee', 'programmee'], true) && $this->published_at?->isPast()
            && $this->categorie?->active && $this->article() !== null;
    }

    /** @return array<string, mixed>|null article de la gestion */
    public function article(): ?array
    {
        return CatalogueGestion::article($this->sku);
    }

    /**
     * Formules de la fiche (achat, abonnement…) : articles de la gestion présentés côte à côte, dans l'ordre saisi.
     * Seules celles que la gestion propose sont gardées. Sans formule saisie : aucune (la fiche vend son propre code).
     *
     * @return list<array{sku: string, titre: string, points: list<string>}>
     */
    public function formulesListe(): array
    {
        $articles = CatalogueGestion::articles();

        return array_values(array_filter(array_map(fn ($f) => [
            'sku' => trim((string) ($f['sku'] ?? '')),
            'titre' => trim((string) ($f['titre'] ?? '')),
            'points' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($f['points'] ?? '')) ?: []), 'filled')),
        ], (array) $this->formules), fn (array $f) => $f['sku'] !== '' && isset($articles[$f['sku']])));
    }

    /**
     * Options de la fiche : articles de la gestion pris en plus d'une formule, une fois (case dans chaque formule). Seules
     * celles que la gestion vend sans abonnement sont gardées.
     *
     * @return list<array{sku: string, titre: string, description: string}>
     */
    public function optionsListe(): array
    {
        $articles = CatalogueGestion::articles();

        return array_values(array_filter(array_map(fn ($o) => [
            'sku' => trim((string) ($o['sku'] ?? '')),
            'titre' => trim((string) ($o['titre'] ?? '')),
            'description' => trim((string) ($o['description'] ?? '')),
        ], (array) $this->options), fn (array $o) => $o['sku'] !== '' && $o['sku'] !== $this->sku
            && isset($articles[$o['sku']]) && empty($articles[$o['sku']]['subscription'])));
    }

    /** @return array<string, string> codes vendus par cette fiche (le sien, ceux de ses formules et de ses options) => intitulé */
    public function codes(): array
    {
        $codes = [$this->sku => $this->title];
        foreach ((array) $this->formules as $f) {
            if (filled($f['sku'] ?? null)) {
                $codes[trim((string) $f['sku'])] = filled($f['titre'] ?? null) ? $this->title.' · '.trim((string) $f['titre']) : $this->title;
            }
        }
        foreach ((array) $this->options as $o) {
            if (filled($o['sku'] ?? null)) {
                $codes[trim((string) $o['sku'])] ??= 'Option : '.(filled($o['titre'] ?? null) ? trim((string) $o['titre']) : $this->title);
            }
        }

        return $codes;
    }

    /** Fiche en vente qui propose ce code, en propre ou parmi ses formules. */
    public static function parCode(string $sku): ?self
    {
        return self::enVente()->first(fn (Produit $p) => array_key_exists($sku, $p->codes()));
    }

    /** « Carton de 30 éthylotests », ou null pour un article vendu à l'unité. */
    public function conditionnementLibelle(): ?string
    {
        if ((int) $this->conditionnement < 2) {
            return null;
        }

        return 'Lot de '.$this->conditionnement.' '.(filled($this->unite) ? $this->unite : 'unités');
    }

    public function path(): string
    {
        return '/boutique/'.($this->categorie?->slug ?? 'produits').'/'.$this->slug;
    }

    public function url(): string
    {
        return url($this->path());
    }

    /** @return list<int> photos de la médiathèque, la première sert de vignette */
    public function photosListe(): array
    {
        return array_values(array_filter(array_map('intval', (array) $this->photos)));
    }

    public function vignette(): ?int
    {
        return $this->photosListe()[0] ?? null;
    }

    /** @return list<array{libelle: string, valeur: string}> */
    public function caracteristiquesListe(): array
    {
        return array_values(array_filter((array) $this->caracteristiques, fn ($c) => filled($c['libelle'] ?? null) && filled($c['valeur'] ?? null)));
    }

    public function seo(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->seo ?? [], $key, $default);
    }

    public function visibleBlocks(): array
    {
        return Page::filterVisible($this->blocks ?? []);
    }

    /** @return Collection<int, Produit> autres produits en vente de la même catégorie */
    public function voisins(int $limit = 3): Collection
    {
        return self::enVente(self::query()->where('categorie_id', $this->categorie_id)->whereKeyNot($this->getKey()))->take($limit);
    }
}
