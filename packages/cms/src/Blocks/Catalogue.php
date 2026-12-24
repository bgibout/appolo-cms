<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Modules;

/** Liste des blocs disponibles dans l'éditeur de pages, dans l'ordre du sélecteur. */
class Catalogue
{
    /** @var list<class-string<Block>> */
    public const BLOCKS = [
        Hero::class,
        Reassurance::class,
        Texte::class,
        TexteVisuel::class,
        Colonnes::class,
        Etapes::class,
        Journee::class,
        GrilleFonctions::class,
        CaptureAnnotee::class,
        MurEcrans::class,
        CartesSecteurs::class,
        Chiffres::class,
        GrilleTarifaire::class,
        OptionsModules::class,
        Tableau::class,
        Faq::class,
        Temoignage::class,
        Logos::class,
        AppelAction::class,
        Formulaire::class,
        Diagnostic::class,
        DerniersGuides::class,
        DernieresRealisations::class,
        Produits::class,
        OffreProduit::class,
        Equipe::class,
        Coordonnees::class,
        Video::class,
        Tutoriel::class,
        Tutoriels::class,
        Galerie::class,
    ];

    /**
     * Blocs de l'éditeur : ceux que l'installation propose (Configuration › Apparence › Blocs proposés), plus ceux que le contenu
     * emploie déjà, pour qu'un bloc décoché reste modifiable là où il sert.
     *
     * @param  array<int, array{type?: string}>|null  $present  blocs du contenu en cours d'édition
     * @return array<\Filament\Forms\Components\Builder\Block>
     */
    public static function builderBlocks(?array $present = null): array
    {
        $names = array_unique([...self::enabled(), ...collect($present ?? [])->pluck('type')->filter()->all()]);

        return collect(self::BLOCKS)->filter(fn (string $block) => in_array($block::name(), $names, true))
            ->map(fn (string $block) => $block::builderBlock())->values()->all();
    }

    /** @return list<string> noms des blocs proposés aux rédacteurs */
    public static function enabled(): array
    {
        $all = array_map(fn (string $block) => $block::name(), self::BLOCKS);
        $chosen = Setting::get('blocs');
        $proposes = is_array($chosen) ? array_values(array_intersect($all, $chosen)) : $all;

        // Les blocs d'un module désactivé (Configuration › Modules) ne sont pas proposés.
        return array_values(array_diff($proposes, Modules::blocsInactifs()));
    }

    /** @return class-string<Block>|null */
    public static function find(string $name): ?string
    {
        foreach (self::BLOCKS as $block) {
            if ($block::name() === $name) {
                return $block;
            }
        }

        return null;
    }
}
