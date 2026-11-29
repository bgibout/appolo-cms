<?php

namespace Appolo\Cms\Filament\Resources\Media\Pages;

use Appolo\Cms\Filament\Resources\Media\MediaResource;
use Filament\Resources\Pages\ListRecords;

class ListMedia extends ListRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [MediaResource::uploadAction()];
    }
}
