<?php

namespace Appolo\Cms\Boutique\Reprise;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Lecture d'une copie de la base de l'ancienne boutique PrestaShop (1.6 à 9), en lecture seule : clients actifs,
 * fiches produits en français avec leur catégorie, leurs images et leurs caractéristiques. Rien n'y est écrit.
 */
class PrestaShop
{
    private Connection $db;

    private int $langue;

    public function __construct(string $connexion, private string $prefixe = 'ps_')
    {
        $this->db = DB::connection($connexion);
        $this->langue = (int) ($this->db->table($this->t('lang'))->where('iso_code', 'fr')->value('id_lang')
            ?? $this->db->table($this->t('lang'))->min('id_lang') ?? 1);
    }

    /** Connexion à une base décrite par une adresse (mysql://utilisateur:mot-de-passe@hôte:port/base). */
    public static function depuisAdresse(string $adresse, string $prefixe = 'ps_'): self
    {
        config(['database.connections.cms_prestashop' => ['driver' => parse_url($adresse, PHP_URL_SCHEME) === 'sqlite' ? 'sqlite' : 'mysql',
            'url' => $adresse, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'foreign_key_constraints' => false]]);
        DB::purge('cms_prestashop');

        return new self('cms_prestashop', $prefixe);
    }

    /**
     * Clients actifs, ni supprimés ni invités, avec le téléphone et la société de leur première adresse.
     *
     * @return list<array<string, mixed>>
     */
    public function clients(): array
    {
        $adresses = $this->db->table($this->t('address'))->where('deleted', 0)->orderBy('id_address')->get()->groupBy('id_customer');

        return $this->db->table($this->t('customer'))->where('active', 1)->where('deleted', 0)->where('is_guest', 0)->orderBy('id_customer')->get()
            ->map(function ($c) use ($adresses) {
                $adresse = $adresses->get($c->id_customer)?->first();

                return [
                    'id' => (string) $c->id_customer,
                    'email' => mb_strtolower(trim((string) $c->email)),
                    'prenom' => self::texte($c->firstname),
                    'nom' => self::texte($c->lastname),
                    'societe' => self::texte($c->company ?? null) ?: self::texte($adresse->company ?? null),
                    'siret' => self::siret((string) ($c->siret ?? '')),
                    'telephone' => self::texte($adresse->phone_mobile ?? null) ?: self::texte($adresse->phone ?? null),
                    'mot_de_passe' => (string) $c->passwd,
                    'depuis' => $c->date_add,
                ];
            })->all();
    }

    /**
     * Fiches produits (une par produit, première boutique), dans l'ordre d'origine.
     *
     * @return list<array<string, mixed>>
     */
    public function produits(): array
    {
        $categories = $this->categories();
        // Catégorie d'un produit : celle par défaut si c'en est une vraie, sinon la première vraie où il est rangé
        // (PrestaShop range souvent tout par défaut dans « Accueil »).
        $rangements = $this->db->table($this->t('category_product'))->orderBy('position')->get(['id_product', 'id_category'])
            ->groupBy('id_product')->map(fn ($l) => $l->pluck('id_category')->map(fn ($id) => (int) $id)->first(fn ($id) => isset($categories[$id])));
        $images = $this->db->table($this->t('image'))->orderByDesc('cover')->orderBy('position')->get()->groupBy('id_product');
        $caracteristiques = $this->db->table($this->t('feature_product').' as fp')
            ->join($this->t('feature_lang').' as fl', fn ($j) => $j->on('fl.id_feature', '=', 'fp.id_feature')->where('fl.id_lang', $this->langue))
            ->join($this->t('feature_value_lang').' as fv', fn ($j) => $j->on('fv.id_feature_value', '=', 'fp.id_feature_value')->where('fv.id_lang', $this->langue))
            ->orderBy('fp.id_feature')->get(['fp.id_product', 'fl.name', 'fv.value'])->groupBy('id_product');

        return $this->db->table($this->t('product').' as p')
            ->join($this->t('product_lang').' as pl', fn ($j) => $j->on('pl.id_product', '=', 'p.id_product')->where('pl.id_lang', $this->langue))
            ->orderBy('p.id_product')->orderBy('pl.id_shop')
            ->get(['p.id_product', 'p.reference', 'p.active', 'p.id_category_default', 'pl.name', 'pl.description', 'pl.description_short', 'pl.link_rewrite', 'pl.meta_title', 'pl.meta_description'])
            ->unique('id_product')
            ->map(fn ($p) => [
                'id' => (string) $p->id_product,
                'sku' => trim((string) $p->reference),
                'titre' => self::texte($p->name),
                'slug' => (string) $p->link_rewrite,
                'actif' => (bool) $p->active,
                'chapo' => self::texte(strip_tags((string) $p->description_short)),
                'description' => trim((string) $p->description),
                'categorie' => $categories[(int) $p->id_category_default] ?? $categories[$rangements->get($p->id_product) ?? 0] ?? null,
                'images' => $images->get($p->id_product)?->pluck('id_image')->map(fn ($id) => (int) $id)->all() ?? [],
                'caracteristiques' => $caracteristiques->get($p->id_product)?->map(fn ($c) => ['libelle' => self::texte($c->name), 'valeur' => self::texte($c->value)])->values()->all() ?? [],
                'seo' => array_filter(['title' => self::texte($p->meta_title), 'description' => self::texte($p->meta_description)]),
            ])->values()->all();
    }

    /** Chemin de l'image d'origine sur l'ancien site : img/p/1/2/3/123.jpg pour l'image 123. */
    public static function cheminImage(int $id): string
    {
        return 'img/p/'.implode('/', str_split((string) $id)).'/'.$id.'.jpg';
    }

    /** @return array<int, array{titre: string, slug: string, chapo: string, ordre: int}> catégories hors racine et accueil */
    private function categories(): array
    {
        return $this->db->table($this->t('category').' as c')
            ->join($this->t('category_lang').' as cl', fn ($j) => $j->on('cl.id_category', '=', 'c.id_category')->where('cl.id_lang', $this->langue))
            ->where('c.level_depth', '>', 1)->where('c.is_root_category', 0)
            ->orderBy('c.id_category')->orderBy('cl.id_shop')
            ->get(['c.id_category', 'c.position', 'cl.name', 'cl.link_rewrite', 'cl.description'])
            ->unique('id_category')
            ->mapWithKeys(fn ($c) => [(int) $c->id_category => ['titre' => self::texte($c->name), 'slug' => (string) $c->link_rewrite,
                'chapo' => self::texte(strip_tags((string) $c->description)), 'ordre' => (int) $c->position]])
            ->all();
    }

    /**
     * SIRET d'une saisie libre : 14 chiffres d'un seul tenant une fois les espaces et points retirés
     * (« 982 962 409 000 16 », « 904227808 / 90422780800014 ») ; sinon les chiffres seuls, refusés plus loin.
     */
    public static function siret(string $saisie): string
    {
        $compact = preg_replace('/[\s.\-]+/u', '', $saisie);
        if (preg_match_all('/(?<!\d)\d{14}(?!\d)/', (string) $compact, $m) === 1) {
            return $m[0][0];
        }

        return preg_replace('/\D/', '', $saisie);
    }

    private function t(string $table): string
    {
        return $this->prefixe.$table;
    }

    private static function texte(mixed $valeur): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode((string) $valeur, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
