<?php

namespace Appolo\Cms\Filament\Resources\Guides\Pages;

use Appolo\Cms\Filament\Resources\Guides\GuideResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGuide extends CreateRecord
{
    protected static string $resource = GuideResource::class;

    protected function getRedirectUrl(): string
    {
        return GuideResource::getUrl('edit', ['record' => $this->record]);
    }
}
