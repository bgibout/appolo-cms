<?php

namespace Appolo\Cms\Filament\Resources\Commandes;

use Appolo\Cms\Boutique\CommandesGestion;
use Appolo\Cms\Boutique\Confirmation;
use Appolo\Cms\Boutique\GestionIndisponible;
use Appolo\Cms\Filament\Resources\Commandes\Pages\ListCommandes;
use Appolo\Cms\Models\Commande;
use Appolo\Cms\Models\Produit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Commandes passées sur le site, en lecture : la commande, le client et la facture se traitent dans APPOLO Gestion
 * (Logistique). « Relire dans la gestion » rattrape un webhook perdu.
 */
class CommandeResource extends Resource
{
    protected static ?string $model = Commande::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique';

    protected static ?string $modelLabel = 'commande';

    protected static ?string $pluralModelLabel = 'commandes';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return Produit::active() && parent::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('numero')->label('N°')->searchable()->weight('medium')->description(fn (Commande $r) => $r->type === Commande::ABONNEMENT ? 'Borne avec abonnement' : null),
                TextColumn::make('nom')->label('Client')->searchable()->description(fn (Commande $r) => $r->client?->societe ?? $r->email),
                TextColumn::make('montant_ttc')->label('Montant TTC')->money('EUR', locale: 'fr'),
                TextColumn::make('statut')->label('Paiement')->badge()
                    ->formatStateUsing(fn (string $state) => Commande::STATUTS[$state] ?? $state)
                    ->color(fn (string $state) => [Commande::PAYEE => 'success', Commande::EXPIREE => 'gray'][$state] ?? 'warning'),
                TextColumn::make('reference')->label('Commande de la gestion')->placeholder('—')->searchable(),
                TextColumn::make('created_at')->label('Le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('statut')->label('Paiement')->options(Commande::STATUTS)])
            ->recordActions([
                Action::make('relire')->label('Relire dans la gestion')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->visible(fn (Commande $r) => ! $r->estPayee())
                    ->action(function (Commande $record) {
                        try {
                            $etat = CommandesGestion::etat($record);
                        } catch (GestionIndisponible) {
                            Notification::make()->danger()->title('Gestion injoignable')->send();

                            return;
                        }
                        $record = $etat ? Confirmation::appliquer($record, $etat) : $record;
                        Notification::make()->success()->title('Paiement : '.(Commande::STATUTS[$record->statut] ?? $record->statut))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCommandes::route('/')];
    }
}
