<?php

namespace Appolo\Cms\Filament\Resources\PaquetImports;

use Appolo\Cms\Filament\Resources\PaquetImports\Pages\ListPaquetImports;
use Appolo\Cms\Filament\Resources\PaquetImports\Pages\SimulationPaquet;
use Appolo\Cms\Models\PaquetImport;
use Appolo\Cms\Paquet\Simulation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Administration › Paquet de site : exporter le site, importer un paquet (simulation d'abord, rien n'est appliqué avant
 * « Importer »), journal des imports et annulation du dernier. Réservé aux administrateurs.
 */
class PaquetImportResource extends Resource
{
    protected static ?string $model = PaquetImport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Paquet de site';

    protected static ?string $modelLabel = 'import de paquet';

    protected static ?string $pluralModelLabel = 'imports de paquets';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getBreadcrumb(): string
    {
        return 'Paquet de site';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Aucun import pour l\'instant')
            ->emptyStateDescription('« Importer un paquet » montre d\'abord ce qui changerait : rien n\'est appliqué avant votre accord.')
            ->columns([
                TextColumn::make('id')->label('N°'),
                TextColumn::make('created_at')->label('Reçu le')->dateTime('d/m/Y H:i'),
                TextColumn::make('fichier_nom')->label('Paquet')->description(fn (PaquetImport $r) => isset($r->simulation['manifeste']['site']) ? 'du site « '.$r->simulation['manifeste']['site'].' »' : null),
                TextColumn::make('mode')->label('Mode')->formatStateUsing(fn (string $state) => Simulation::MODES[$state] ?? $state),
                TextColumn::make('statut')->label('État')->badge()
                    ->formatStateUsing(fn (string $state) => PaquetImport::STATUTS[$state] ?? $state)
                    ->color(fn (string $state) => ['simule' => 'gray', 'applique' => 'success', 'annule' => 'warning', 'echec' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('user.name')->label('Par')->placeholder('ligne de commande'),
                TextColumn::make('applique_le')->label('Importé le')->dateTime('d/m/Y H:i')->placeholder('—'),
            ])
            ->recordUrl(fn (PaquetImport $r) => static::getUrl('simulation', ['record' => $r]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaquetImports::route('/'),
            'simulation' => SimulationPaquet::route('/{record}'),
        ];
    }
}
