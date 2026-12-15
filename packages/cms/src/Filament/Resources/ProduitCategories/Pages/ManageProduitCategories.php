<?php

namespace Appolo\Cms\Filament\Resources\ProduitCategories\Pages;

use Appolo\Cms\Filament\Resources\ProduitCategories\ProduitCategorieResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProduitCategories extends ManageRecords
{
    protected static string $resource = ProduitCategorieResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
