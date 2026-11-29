<?php

namespace Appolo\Cms\Filament\Resources\Pages\Pages;

use Appolo\Cms\Filament\Concerns\ApercuEnDirect;
use Appolo\Cms\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    use ApercuEnDirect;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->coteACoteAction()];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return Pages::prepare($data);
    }

    protected function getRedirectUrl(): string
    {
        return PageResource::getUrl('edit', ['record' => $this->record]);
    }
}
