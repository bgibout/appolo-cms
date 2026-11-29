<?php

namespace Appolo\Cms\Blocks;

/** Liste des blocs disponibles dans l'éditeur de pages, dans l'ordre du sélecteur. */
class Catalogue
{
    /** @var list<class-string<Block>> */
    public const BLOCKS = [
        Hero::class,
        Reassurance::class,
        Texte::class,
        TexteVisuel::class,
        Etapes::class,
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
        DerniersGuides::class,
        Equipe::class,
        Coordonnees::class,
        Video::class,
        Galerie::class,
    ];

    /** @return array<\Filament\Forms\Components\Builder\Block> */
    public static function builderBlocks(): array
    {
        return array_map(fn (string $block) => $block::builderBlock(), self::BLOCKS);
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
