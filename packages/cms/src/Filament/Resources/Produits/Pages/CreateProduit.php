<?php

namespace Appolo\Cms\Filament\Resources\Produits\Pages;

use Appolo\Cms\Filament\Concerns\ApercuEnDirect;
use Appolo\Cms\Filament\Resources\Produits\ProduitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduit extends CreateRecord
{
    use ApercuEnDirect;

    protected static string $resource = ProduitResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->coteACoteAction()];
    }

    protected function getRedirectUrl(): string
    {
        return ProduitResource::getUrl('edit', ['record' => $this->record]);
    }
}
