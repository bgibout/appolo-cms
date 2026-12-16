<?php

namespace Appolo\Cms\Support;

use Appolo\Cms\Models\Setting;

/**
 * Modules activables de l'installation (Configuration › Modules). Un module désactivé disparaît du site (adresses en
 * 404, blocs vides) et de l'admin (menu, blocs proposés aux rédacteurs) ; ses contenus et réglages sont gardés et
 * reviennent à la réactivation. Un paquet de site qui emploie un module l'active à l'import (Paquet\Prerequis).
 */
class Modules
{
    /** @var array<string, array{label: string, reglage: ?string, blocs: list<string>, description: string}> */
    public const LISTE = [
        'realisations' => [
            'label' => 'Réalisations (portfolio)',
            'reglage' => 'realisations_actives',
            'blocs' => ['dernieres_realisations'],
            'description' => 'Liste /realisations, fiches projet et bloc « Dernières réalisations ». Titre, présentation et services : Configuration › Rubriques.',
        ],
        'guides' => [
            'label' => 'Guides',
            'reglage' => null,
            'blocs' => [],
            'description' => 'Toujours présent.',
        ],
        'boutique' => [
            'label' => 'Boutique en ligne',
            'reglage' => 'boutique_active',
            'blocs' => ['produits', 'offre_produit'],
            'description' => 'Rubrique /boutique : catégories et fiches produits rédigées ici, reliées par leur code aux articles d\'APPOLO Gestion, qui donne les prix, le stock et les offres avec abonnement. Blocs « Produits » et « Offre d\'un produit ».',
        ],
        'diagnostic' => [
            'label' => 'Diagnostic offert',
            'reglage' => 'diagnostic_actif',
            'blocs' => ['diagnostic'],
            'description' => 'Bloc « Diagnostic offert » : le visiteur donne l\'adresse de son site, reçoit un score et trois priorités, le rapport part par e-mail et la demande arrive dans les Demandes (et APPOLO Gestion).',
        ],
    ];

    public static function actif(string $module): bool
    {
        $def = self::LISTE[$module] ?? null;

        return $def !== null && ($def['reglage'] === null || (bool) Setting::get($def['reglage']));
    }

    /** @return list<string> blocs fournis par des modules désactivés */
    public static function blocsInactifs(): array
    {
        $blocs = [];
        foreach (self::LISTE as $cle => $def) {
            if (! self::actif($cle)) {
                array_push($blocs, ...$def['blocs']);
            }
        }

        return $blocs;
    }
}
