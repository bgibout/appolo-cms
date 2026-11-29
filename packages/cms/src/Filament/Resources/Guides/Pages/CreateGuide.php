<?php

namespace Appolo\Cms\Filament\Resources\Guides\Pages;

use Appolo\Cms\Filament\Concerns\ApercuEnDirect;
use Appolo\Cms\Filament\Resources\Guides\GuideResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGuide extends CreateRecord
{
    use ApercuEnDirect;

    protected static string $resource = GuideResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->coteACoteAction()];
    }

    protected function getRedirectUrl(): string
    {
        return GuideResource::getUrl('edit', ['record' => $this->record]);
    }
}
