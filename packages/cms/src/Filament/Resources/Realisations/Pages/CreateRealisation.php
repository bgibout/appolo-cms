<?php

namespace Appolo\Cms\Filament\Resources\Realisations\Pages;

use Appolo\Cms\Filament\Concerns\ApercuEnDirect;
use Appolo\Cms\Filament\Resources\Realisations\RealisationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRealisation extends CreateRecord
{
    use ApercuEnDirect;

    protected static string $resource = RealisationResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->coteACoteAction()];
    }

    protected function getRedirectUrl(): string
    {
        return RealisationResource::getUrl('edit', ['record' => $this->record]);
    }
}
