<?php

namespace Appolo\Cms\Filament\Resources\Produits\Pages;

use Appolo\Cms\Filament\Concerns\ApercuEnDirect;
use Appolo\Cms\Filament\Resources\Produits\ProduitResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduit extends EditRecord
{
    use ApercuEnDirect;

    protected static string $resource = ProduitResource::class;

    protected function getHeaderActions(): array
    {
        return [ProduitResource::previewAction(), $this->coteACoteAction(), DeleteAction::make()];
    }
}
