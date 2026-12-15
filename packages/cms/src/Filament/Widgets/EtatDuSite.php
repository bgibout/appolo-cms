<?php

namespace Appolo\Cms\Filament\Widgets;

use Appolo\Cms\Support\TableauDeBord;
use Filament\Widgets\Widget;

/** Tableau de bord : contenus modifiés en dernier, points à corriger pour le référencement, version du CMS. */
class EtatDuSite extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isDiscovered = false;

    protected string $view = 'cms::admin.widgets.etat-du-site';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        return [
            'modifies' => TableauDeBord::modifies(),
            'attente' => TableauDeBord::enAttente(),
            'points' => TableauDeBord::aCorriger(),
            'version' => TableauDeBord::version(),
        ];
    }
}
