<?php

namespace Appolo\Cms\Filament\Resources\Guides\Pages;

use Appolo\Cms\Filament\Concerns\ApercuEnDirect;
use Appolo\Cms\Filament\Resources\Guides\GuideResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGuide extends EditRecord
{
    use ApercuEnDirect;

    protected static string $resource = GuideResource::class;

    protected function getHeaderActions(): array
    {
        return [GuideResource::previewAction(), $this->coteACoteAction(), DeleteAction::make()];
    }
}
