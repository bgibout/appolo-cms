<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Realisation;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Collection;

/**
 * Réalisations du portfolio : les dernières (mises en avant d'abord), celles d'un service, ou un choix fait à la main.
 * Rien ne s'affiche tant que la rubrique est désactivée ou qu'aucune réalisation n'est en ligne.
 */
class DernieresRealisations extends Block
{
    public static function name(): string
    {
        return 'dernieres_realisations';
    }

    public static function label(): string
    {
        return 'Dernières réalisations';
    }

    public static function icon(): string
    {
        return 'heroicon-o-briefcase';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->default('Nos réalisations')->maxLength(140)]),
            Fields::row([
                TextInput::make('nombre')->label('Nombre de réalisations')->numeric()->minValue(1)->maxValue(9)->default(3),
                Select::make('service')->label('Service')->options(fn () => Realisation::services())->placeholder('Tous'),
                Toggle::make('lien_liste')->label('Lien vers toutes les réalisations')->default(true)->inline(false),
            ], 3),
            Select::make('choix')->label('Ou choisir les réalisations')->multiple()->searchable()
                ->options(fn () => Realisation::query()->orderBy('title')->pluck('title', 'id')->all())
                ->helperText('Vide : les dernières, mises en avant d\'abord. Rempli : celles-ci, dans cet ordre.'),
        ];
    }

    public static function references(): array
    {
        return ['choix' => 'realisation'];
    }

    public static function sample(): array
    {
        return ['titre' => 'Nos réalisations', 'nombre' => 3, 'service' => null, 'lien_liste' => true, 'choix' => []];
    }

    /** Réalisations à afficher pour ces réglages de bloc. */
    public static function items(array $data): Collection
    {
        if (! Realisation::active()) {
            return collect();
        }
        $choix = array_values(array_filter(array_map('intval', (array) ($data['choix'] ?? []))));
        if ($choix) {
            return Realisation::published()->whereKey($choix)->get()->sortBy(fn (Realisation $r) => array_search($r->id, $choix, true))->values();
        }
        $nombre = max(1, min(9, (int) ($data['nombre'] ?? 3) ?: 3));
        $service = $data['service'] ?? null;

        return Realisation::published()->ordered()->get()
            ->when(filled($service), fn ($c) => $c->filter(fn (Realisation $r) => in_array($service, (array) $r->services, true)))
            ->take($nombre)->values();
    }
}
