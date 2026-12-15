<?php

namespace Appolo\Cms\Filament\Resources\Produits\Pages;

use Appolo\Cms\Filament\Resources\Produits\ProduitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProduits extends ListRecords
{
    protected static string $resource = ProduitResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
