<?php

namespace Appolo\Cms\Models;

use Appolo\Cms\Boutique\Offre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

/** Catégorie de la boutique : /boutique/{slug}, ses produits en ligne, dans l'ordre choisi. */
class ProduitCategorie extends Model
{
    protected $table = 'boutique_categories';

    protected $fillable = ['title', 'slug', 'chapo', 'cover_media', 'ordre', 'active', 'pros', 'seo'];

    protected function casts(): array
    {
        return ['seo' => 'array', 'cover_media' => 'integer', 'ordre' => 'integer', 'active' => 'boolean', 'pros' => 'boolean'];
    }

    public function produits(): HasMany
    {
        return $this->hasMany(Produit::class, 'categorie_id');
    }

    public function scopeVisibles(Builder $query): Builder
    {
        return $query->where('active', true)->orderBy('ordre')->orderBy('title');
    }

    /** Catégories de la boutique publique : sans celles réservées aux pros, sauf pour un compte pro validé et connecté. */
    public function scopeOuvertes(Builder $query, ?bool $pro = null): Builder
    {
        $pro ??= (bool) Offre::clientConnecte()?->estPro();

        return $pro ? $query : $query->where('pros', false);
    }

    public function path(): string
    {
        return '/boutique/'.$this->slug;
    }

    public function url(): string
    {
        return url($this->path());
    }

    public function seo(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->seo ?? [], $key, $default);
    }
}
