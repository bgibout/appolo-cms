<?php

namespace Appolo\Cms\Filament\Resources\Menus\Pages;

use Appolo\Cms\Filament\Resources\Menus\MenuResource;
use Appolo\Cms\Models\Menu;
use Filament\Resources\Pages\EditRecord;

class EditMenu extends EditRecord
{
    protected static string $resource = MenuResource::class;

    public function getTitle(): string
    {
        return Menu::LOCATIONS[$this->record->location] ?? 'Menu';
    }

    public function getSubheading(): ?string
    {
        return 'Glissez les éléments pour les réordonner. Aperçu : enregistrez puis ouvrez le site.';
    }
}
