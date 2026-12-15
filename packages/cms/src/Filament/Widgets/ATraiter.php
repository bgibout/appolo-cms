<?php

namespace Appolo\Cms\Filament\Widgets;

use Appolo\Cms\Models\Produit;
use Appolo\Cms\Support\Modules;
use Appolo\Cms\Support\TableauDeBord;
use Filament\Widgets\Widget;

/** Tableau de bord : ce qui attend une action (demandes, commandes de la boutique, diagnostics offerts). */
class ATraiter extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isDiscovered = false;

    protected string $view = 'cms::admin.widgets.a-traiter';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected function getViewData(): array
    {
        return [
            'demandes' => TableauDeBord::demandes(),
            'commandes' => Produit::active() ? TableauDeBord::commandes() : null,
            'diagnostics' => Modules::actif('diagnostic') ? TableauDeBord::diagnostics() : null,
        ];
    }
}
