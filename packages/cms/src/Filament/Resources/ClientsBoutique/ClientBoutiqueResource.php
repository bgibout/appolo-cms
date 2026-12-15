<?php

namespace Appolo\Cms\Filament\Resources\ClientsBoutique;

use Appolo\Cms\Boutique\ComptesGestion;
use Appolo\Cms\Boutique\Invitation;
use Appolo\Cms\Filament\Resources\ClientsBoutique\Pages\ListClientsBoutique;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Produit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

/**
 * Comptes pros de la boutique, en lecture : la décision se prend dans APPOLO Gestion (Logistique › Comptes de la
 * boutique) et revient par webhook. « Relire dans la gestion » rattrape un webhook perdu ; supprimer ferme l'accès.
 */
class ClientBoutiqueResource extends Resource
{
    protected static ?string $model = ClientBoutique::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique';

    protected static ?string $recordTitleAttribute = 'societe';

    protected static ?string $modelLabel = 'compte pro';

    protected static ?string $pluralModelLabel = 'comptes pros';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return Produit::active() && parent::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $attente = ClientBoutique::query()->where('statut', ClientBoutique::PENDING)->count();

        return $attente ? (string) $attente : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('societe')->label('Raison sociale'),
            TextEntry::make('siret')->label('SIRET'),
            TextEntry::make('contact')->label('Contact')->state(fn (ClientBoutique $record) => $record->nomComplet()),
            TextEntry::make('email')->label('E-mail')->copyable(),
            TextEntry::make('telephone')->label('Téléphone')->placeholder('—'),
            TextEntry::make('activite')->label('Activité')->placeholder('—'),
            TextEntry::make('message')->label('Message')->placeholder('—')->columnSpanFull(),
            TextEntry::make('statut')->label('État')->badge()->formatStateUsing(fn (string $state) => ClientBoutique::STATUTS[$state] ?? $state),
            TextEntry::make('note')->label('Motif du refus')->placeholder('—'),
            TextEntry::make('created_at')->label('Demandé le')->dateTime('d/m/Y H:i'),
            TextEntry::make('repris_at')->label('Repris de l\'ancienne boutique')->dateTime('d/m/Y')->placeholder('—'),
            TextEntry::make('invite_at')->label('Invitation envoyée')->dateTime('d/m/Y H:i')->placeholder('—'),
            TextEntry::make('connecte_at')->label('Dernière connexion')->dateTime('d/m/Y H:i')->placeholder('—'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('societe')->label('Entreprise')->searchable()->weight('medium')->description(fn (ClientBoutique $record) => $record->nomComplet()),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('siret')->label('SIRET')->searchable(),
                TextColumn::make('statut')->label('État')->badge()
                    ->formatStateUsing(fn (string $state) => ClientBoutique::STATUTS[$state] ?? $state)
                    ->color(fn (string $state) => [ClientBoutique::ACCEPTED => 'success', ClientBoutique::REFUSED => 'danger'][$state] ?? 'warning'),
                TextColumn::make('created_at')->label('Demandé le')->date('d/m/Y')->sortable(),
                TextColumn::make('connecte_at')->label('Connexion')->since()->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('statut')->label('État')->options(ClientBoutique::STATUTS),
                TernaryFilter::make('repris')->label('Ancienne boutique')->attribute('repris_at')->nullable()->trueLabel('Comptes repris')->falseLabel('Nouveaux comptes'),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('relire')->label('Relire dans la gestion')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->action(function (ClientBoutique $record) {
                        ComptesGestion::relire($record);
                        Notification::make()->success()->title('État : '.(ClientBoutique::STATUTS[$record->statut] ?? $record->statut))->send();
                    }),
                Action::make('inviter')->label('Envoyer l\'invitation')->icon(Heroicon::OutlinedEnvelope)->color('gray')
                    ->visible(fn (ClientBoutique $record) => $record->estPro() && $record->estRepris())
                    ->requiresConfirmation()->modalHeading('Envoyer l\'invitation ?')
                    ->modalDescription(fn (ClientBoutique $record) => 'E-mail « compte ouvert » avec le lien pour choisir un mot de passe (deux semaines), à '.$record->email.'.'
                        .($record->invite_at ? ' Déjà envoyé le '.$record->invite_at->format('d/m/Y').'.' : ''))
                    ->action(function (ClientBoutique $record) {
                        Invitation::envoyer($record);
                        Notification::make()->success()->title('Invitation envoyée')->send();
                    }),
                DeleteAction::make()->modalDescription('Le compte ne peut plus se connecter. La demande et le client restent dans la gestion.'),
            ])
            ->toolbarActions([
                BulkAction::make('inviter')->label('Envoyer l\'invitation')->icon(Heroicon::OutlinedEnvelope)
                    ->requiresConfirmation()->modalHeading('Inviter les comptes repris ?')
                    ->modalDescription('Seuls les comptes repris de l\'ancienne boutique et validés par la gestion reçoivent l\'e-mail, avec le lien pour choisir leur mot de passe.')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records) {
                        $n = $records->filter(fn (ClientBoutique $c) => $c->estRepris() && Invitation::envoyer($c))->count();
                        Notification::make()->success()->title($n.' invitation(s) envoyée(s)')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListClientsBoutique::route('/')];
    }
}
