<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Administration › Fichiers : limites de la médiathèque. */
class Fichiers extends PageDeReglages
{
    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $title = 'Fichiers';

    protected static ?string $slug = 'administration/fichiers';

    protected static ?int $navigationSort = 3;

    protected function sections(): array
    {
        return [
            Section::make('Médiathèque')->schema([
                TextInput::make('media_max_mo')->label('Poids maximal d\'un fichier (Mo)')->numeric()->minValue(1)->maxValue(60)->required(),
            ]),
        ];
    }
}
