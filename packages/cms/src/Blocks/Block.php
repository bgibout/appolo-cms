<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Builder\Block as BuilderBlock;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;

/**
 * Un type de bloc de page : ses champs dans l'admin, son gabarit (resources/views/blocks/{name}.blade.php)
 * et un exemple de contenu (utilisé par les tests et la page de démonstration).
 * Pour ajouter un bloc : une classe ici, son gabarit, et une ligne dans Catalogue::BLOCKS.
 */
abstract class Block
{
    abstract public static function name(): string;

    abstract public static function label(): string;

    abstract public static function icon(): string;

    /** @return array<Component|Field> */
    abstract public static function fields(): array;

    /** @return array<string, mixed> */
    abstract public static function sample(): array;

    /** Champ dont la valeur complète le titre du bloc replié dans l'éditeur. */
    public static function titleField(): ?string
    {
        return 'titre';
    }

    /** Classes ajoutées à la section qui entoure le bloc (le hero a ses propres marges, par exemple). */
    public static function sectionClass(array $data): string
    {
        return '';
    }

    public static function view(): string
    {
        return 'cms::blocks.'.str_replace('_', '-', static::name());
    }

    public static function builderBlock(): BuilderBlock
    {
        return BuilderBlock::make(static::name())
            ->label(function (?array $state) {
                $title = static::titleField() ? trim(strip_tags((string) ($state[static::titleField()] ?? ''))) : '';

                return static::label().($title !== '' ? ' · '.str($title)->limit(60) : '');
            })
            ->icon(static::icon())
            ->schema([...static::fields(), Fields::options()]);
    }
}
