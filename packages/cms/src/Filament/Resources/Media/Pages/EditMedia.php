<?php

namespace Appolo\Cms\Filament\Resources\Media\Pages;

use Appolo\Cms\Filament\Resources\Media\MediaResource;
use Appolo\Cms\Models\Media;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            MediaResource::replaceAction(),
            DeleteAction::make()
                ->disabled(fn (Media $record) => $record->isUsed())
                ->tooltip(fn (Media $record) => $record->isUsed() ? 'Utilisé dans : '.implode(', ', $record->usages()) : null),
        ];
    }
}
