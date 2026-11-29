<?php

namespace Appolo\Cms\Filament\Resources\Realisations\Pages;

use Appolo\Cms\Filament\Concerns\ApercuEnDirect;
use Appolo\Cms\Filament\Resources\Realisations\RealisationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRealisation extends EditRecord
{
    use ApercuEnDirect;

    protected static string $resource = RealisationResource::class;

    protected function getHeaderActions(): array
    {
        return [RealisationResource::previewAction(), $this->coteACoteAction(), DeleteAction::make()];
    }
}
