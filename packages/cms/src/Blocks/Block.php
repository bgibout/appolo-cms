<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Builder\Block as BuilderBlock;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\View;

/**
 * Un type de bloc de page : ses champs dans l'admin, son gabarit (resources/views/blocks/{name}.blade.php)
 * et un exemple de contenu (utilisé par les tests et la page de démonstration).
 * Pour ajouter un bloc : une classe ici, son gabarit, et une ligne dans Catalogue::BLOCKS.
 *
 * Version de schéma : un bloc qui change ses champs (renommage, nouvelle structure) monte version() et traduit
 * les anciennes données dans upgrade(). Les données gardent leur version sous « _v » ; Schema::upgrade() les remet
 * à jour à la lecture (pages, guides, révisions, paquets de site).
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

    /**
     * Champs du bloc qui désignent un autre contenu par son identifiant, avec le type désigné (« page » ou
     * « realisation »). Le paquet de site les traduit en références portables (adresse, slug). Les médias n'ont pas
     * à être déclarés : toute clé « media », « medias » ou « …_media » est reconnue.
     *
     * @return array<string, string>
     */
    public static function references(): array
    {
        return [];
    }

    /** Autres exemples, un par variante (mise en page, style…), montrés par la page de démonstration. */
    public static function variants(): array
    {
        return [];
    }

    /** Version du schéma des données du bloc ; à monter avec un convertisseur dans upgrade(). */
    public static function version(): int
    {
        return 1;
    }

    /**
     * Traduit les données d'une version antérieure du bloc vers la version suivante ($from + 1).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function upgrade(array $data, int $from): array
    {
        return $data;
    }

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
            ->preview('cms::admin.apercu-item')
            ->schema([
                Grid::make(['default' => 1, 'xl' => 5])->extraAttributes(['class' => 'cms-bloc-grille'])->schema([
                    Group::make([...static::fields(), Fields::options()])->columnSpan(['default' => 1, 'xl' => 2]),
                    View::make('cms::admin.apercu-modale')->viewData(['type' => static::name()])->columnSpan(['default' => 1, 'xl' => 3]),
                ]),
                Hidden::make('_v')->default(static::version())->dehydrateStateUsing(fn () => static::version()),
            ]);
    }
}
