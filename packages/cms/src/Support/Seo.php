<?php

namespace Appolo\Cms\Support;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;

/**
 * Données structurées schema.org du site : Organization / LocalBusiness (l'éditeur du site),
 * SoftwareApplication avec son offre (si elle est réglée), BreadcrumbList, Article pour les guides.
 * La FAQPage est produite par le bloc FAQ et par la FAQ des guides.
 */
class Seo
{
    public static function organization(): array
    {
        [$rue, $ville] = array_pad(array_map('trim', explode(',', (string) Setting::get('adresse'), 2)), 2, '');
        preg_match('/^(\d{5})\s+(.+)$/', $ville, $cp);

        return array_filter([
            '@type' => 'LocalBusiness',
            '@id' => url('/').'#appolo',
            'name' => Setting::get('raison_sociale') ?: 'APPOLO',
            'brand' => ['@type' => 'Brand', 'name' => Setting::siteName()],
            'url' => url('/'),
            'logo' => Media::cached(Setting::get('logo_media'))?->url(),
            'telephone' => Setting::get('telephone'),
            'email' => Setting::get('email'),
            'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $rue, 'postalCode' => $cp[1] ?? null,
                'addressLocality' => $cp[2] ?? $ville, 'addressRegion' => 'Nouvelle-Aquitaine', 'addressCountry' => 'FR']),
            'foundingDate' => filled(Setting::get('annee_creation')) ? (string) (int) Setting::get('annee_creation') : null,
            'areaServed' => collect(explode(',', (string) Setting::get('zones_desservies')))->map(fn ($z) => trim($z))->filter()
                ->map(fn (string $z) => ['@type' => 'Place', 'name' => $z])->values()->all() ?: null,
            'sameAs' => array_values(array_filter([Setting::get('linkedin'), Setting::get('facebook'), Setting::get('instagram'), Setting::get('youtube'), Setting::get('google_business')])) ?: null,
        ]);
    }

    /**
     * Le logiciel présenté par le site et son offre (Configuration › Rubriques › Appli présentée), produit seulement si sa description
     * est remplie. Prix toujours hors taxes.
     */
    public static function software(): ?array
    {
        if (blank($description = Setting::get('logiciel_description'))) {
            return null;
        }
        $prix = filled(Setting::get('offre_prix')) ? str_replace(',', '.', (string) Setting::get('offre_prix')) : null;

        return array_filter([
            '@type' => 'SoftwareApplication',
            'name' => Setting::get('app_nom') ?: Setting::siteName(),
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'url' => url('/'),
            'description' => $description,
            'publisher' => ['@id' => url('/').'#appolo'],
            'offers' => $prix ? [
                '@type' => 'Offer',
                'price' => $prix,
                'priceCurrency' => 'EUR',
                'url' => url('/tarifs'),
                'priceSpecification' => array_filter(['@type' => 'UnitPriceSpecification', 'price' => $prix, 'priceCurrency' => 'EUR',
                    'valueAddedTaxIncluded' => false, 'unitText' => 'mois', 'billingDuration' => 'P1M',
                    'description' => Setting::get('offre_description')], fn ($v) => $v !== null),
            ] : null,
        ]);
    }

    /** @param list<array{0: string, 1: string}> $items Libellé et adresse, de l'accueil à la page courante. */
    public static function breadcrumb(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($item, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => url($item[1])],
                $items, array_keys($items)),
        ];
    }

    /** Fil d'Ariane d'une page : l'accueil, ses pages parentes, elle-même. */
    public static function pageTrail(Page $page): array
    {
        $trail = [];
        for ($p = $page; $p; $p = $p->parent_id ? Page::find($p->parent_id) : null) {
            array_unshift($trail, [$p->title, $p->path]);
        }

        // Page rangée sous la rubrique des guides (« /guides/tutos ») : la rubrique fait partie du chemin.
        $rubrique = str_starts_with($trail[0][1], Guide::racine().'/') ? [[Guide::rubrique(), Guide::racine()]] : [];

        return [['Accueil', '/'], ...$rubrique, ...$trail];
    }

    public static function article(Guide $guide): array
    {
        $image = Media::cached($guide->cover_media);

        return array_filter([
            '@type' => 'Article',
            'headline' => $guide->title,
            'description' => $guide->seo('description') ?: $guide->chapo,
            'datePublished' => $guide->published_at?->toIso8601String(),
            'dateModified' => $guide->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Organization', 'name' => $guide->authorName()],
            'publisher' => ['@id' => url('/').'#appolo'],
            'mainEntityOfPage' => $guide->url(),
            'image' => $image ? $image->url(1600) : null,
            'inLanguage' => 'fr-FR',
        ]);
    }

    /** Réalisation du portfolio : CreativeWork signé par le site, avec le client et l'adresse du projet en ligne. */
    public static function creativeWork(Realisation $realisation): array
    {
        $image = Media::cached($realisation->cover_media);

        return array_filter([
            '@type' => 'CreativeWork',
            'name' => $realisation->title,
            'description' => $realisation->seo('description') ?: $realisation->chapo,
            'creator' => ['@id' => url('/').'#appolo'],
            'sourceOrganization' => filled($realisation->client) ? ['@type' => 'Organization', 'name' => $realisation->client] : null,
            'dateCreated' => $realisation->annee ? (string) $realisation->annee : null,
            'datePublished' => $realisation->published_at?->toIso8601String(),
            'url' => $realisation->url(),
            'sameAs' => $realisation->lien ?: null,
            'image' => $image ? $image->url(1600) : null,
            'keywords' => implode(', ', [...$realisation->serviceLabels(), ...$realisation->outilsListe()]) ?: null,
            'inLanguage' => 'fr-FR',
        ]);
    }

    public static function faq(array $questions): ?array
    {
        return $questions ? ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['reponse']]], $questions)] : null;
    }
}
