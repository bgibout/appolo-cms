<?php

namespace Appolo\Cms\Filament\Resources\Pages\Pages;

use Appolo\Cms\Filament\Concerns\ApercuEnDirect;
use Appolo\Cms\Filament\Resources\Pages\PageResource;
use Appolo\Cms\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use ApercuEnDirect;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PageResource::previewAction(),
            $this->coteACoteAction(),
            PageResource::duplicateAction(),
            DeleteAction::make()
                ->disabled(fn (Page $record) => $record->is_home || $record->children()->exists())
                ->tooltip(fn (Page $record) => $record->is_home ? 'La page d\'accueil ne se supprime pas.' : ($record->children()->exists() ? 'Supprimez ou déplacez d\'abord ses sous-pages.' : null)),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return Pages::prepare($data);
    }
}
