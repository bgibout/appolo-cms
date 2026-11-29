<?php

namespace Appolo\Cms\Filament\Resources\Realisations\Pages;

use Appolo\Cms\Filament\Resources\Realisations\RealisationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRealisations extends ListRecords
{
    protected static string $resource = RealisationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
