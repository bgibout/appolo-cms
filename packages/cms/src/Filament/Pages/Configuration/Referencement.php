<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use Appolo\Cms\Blocks\Fields;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Configuration › Référencement : image de partage et mesure d'audience (les redirections suivent dans le menu). */
class Referencement extends PageDeReglages
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static ?string $title = 'Référencement';

    protected static ?string $slug = 'configuration/referencement';

    protected static ?int $navigationSort = 5;

    protected function sections(): array
    {
        return [
            Section::make('Partage et mesure')->columns(2)->description('Les anciennes adresses à rediriger se règlent dans Configuration › Redirections.')->schema([
                Fields::media('image_partage_media', 'Image de partage par défaut (1200 × 630)'),
                Textarea::make('mesure_audience')->label('Balise de mesure d\'audience')->rows(4)->columnSpanFull()
                    ->helperText('Collée telle quelle dans l\'en-tête des pages, en production seulement. Outil sans cookie conseillé (pas de bandeau à afficher).'),
            ]),
        ];
    }
}
