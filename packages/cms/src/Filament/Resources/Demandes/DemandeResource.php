<?php

namespace Appolo\Cms\Filament\Resources\Demandes;

use Appolo\Cms\Filament\Resources\Demandes\Pages\ManageDemandes;
use Appolo\Cms\Gestion\EnvoiAppli;
use Appolo\Cms\Gestion\GestionLeads;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Support\Integrations;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Demandes de démo, de devis et de contact reçues par le site. Elles partent dans APPOLO Gestion, où elles sont traitées ;
 * cet écran sert de trace et de filet si Gestion ne les a pas prises. Réservé aux administrateurs.
 * Une demande indésirable (spam, message sans objet) se supprime ici, une par une ou en lot : la suppression est définitive
 * et ne touche pas à l'opportunité déjà créée dans Gestion.
 */
class DemandeResource extends Resource
{
    protected static ?string $model = Demande::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $modelLabel = 'demande';

    protected static ?string $pluralModelLabel = 'demandes';

    protected static ?int $navigationSort = -1;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Demande::where('statut', 'nouvelle')->count();

        return $count ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('statut')->label('Statut')->options(Demande::STATUTS)->required()->selectablePlaceholder(false),
            Textarea::make('notes')->label('Notes internes')->rows(4)->maxLength(5000),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact')->columns(2)->schema([
                TextEntry::make('type')->label('Demande')->formatStateUsing(fn ($state) => Demande::TYPES[$state] ?? $state)->badge(),
                TextEntry::make('created_at')->label('Reçue le')->dateTime('d/m/Y à H:i'),
                TextEntry::make('nom_complet')->label('Nom')->state(fn (Demande $r) => $r->nomComplet()),
                TextEntry::make('societe')->label('Société'),
                TextEntry::make('email')->label('E-mail')->copyable(),
                TextEntry::make('telephone')->label('Téléphone')->placeholder('—')->copyable(),
            ]),
            Section::make('Projet')->schema([
                TextEntry::make('details')->label('')->state(fn (Demande $r) => collect($r->details())->map(fn ($v, $k) => "$k : $v")->values()->all())->listWithLineBreaks(),
                TextEntry::make('message')->label('Message')->placeholder('—')->prose(),
            ]),
            Section::make('APPOLO Gestion')->columns(2)->schema([
                TextEntry::make('gestion_status')->label('Envoi')->formatStateUsing(fn ($state) => Demande::GESTION[$state] ?? 'En cours')->badge(),
                TextEntry::make('gestion_opportunity_id')->label('Opportunité')->placeholder('—'),
                TextEntry::make('gestion_attempts')->label('Essais'),
                TextEntry::make('gestion_sent_at')->label('Envoyée le')->dateTime('d/m/Y à H:i')->placeholder('—'),
                TextEntry::make('gestion_error')->label('Dernière erreur')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make(fn () => Integrations::appliNom())->columns(2)
                ->visible(fn (Demande $r) => $r->appli_status !== null || app(EnvoiAppli::class)->configured())
                ->schema([
                    TextEntry::make('appli_status')->label('Envoi')->formatStateUsing(fn ($state) => Demande::APPLI[$state] ?? $state)->badge()->placeholder('Pas envoyée'),
                    TextEntry::make('appli_reference')->label('Référence dans l\'appli')->placeholder('—'),
                    TextEntry::make('appli_attempts')->label('Essais'),
                    TextEntry::make('appli_sent_at')->label('Envoyée le')->dateTime('d/m/Y à H:i')->placeholder('—'),
                    TextEntry::make('appli_error')->label('Dernière erreur')->placeholder('—')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Reçue')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('type')->label('Demande')->formatStateUsing(fn ($state) => Demande::TYPES[$state] ?? $state)->badge(),
                TextColumn::make('societe')->label('Société')->searchable()->description(fn (Demande $r) => $r->nomComplet()),
                TextColumn::make('email')->label('E-mail')->searchable()->toggleable(),
                TextColumn::make('gestion_status')->label('Gestion')->badge()
                    ->formatStateUsing(fn ($state) => Demande::GESTION[$state] ?? 'En cours')
                    ->color(fn ($state) => match ($state) {
                        'envoyee' => 'success', 'echec' => 'danger', default => 'warning'
                    }),
                TextColumn::make('appli_status')->label(fn () => Integrations::appliNom())->badge()
                    ->visible(fn () => app(EnvoiAppli::class)->configured())
                    ->formatStateUsing(fn ($state) => Demande::APPLI[$state] ?? $state)->placeholder('—')
                    ->color(fn ($state) => $state === 'envoyee' ? 'success' : 'danger'),
                TextColumn::make('statut')->label('Statut')->badge()->formatStateUsing(fn ($state) => Demande::STATUTS[$state] ?? $state),
            ])
            ->filters([
                SelectFilter::make('type')->label('Demande')->options(Demande::TYPES),
                SelectFilter::make('statut')->label('Statut')->options(Demande::STATUTS),
                SelectFilter::make('gestion_status')->label('Gestion')->options(Demande::GESTION),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->label('Suivi'),
                Action::make('renvoyer')->label('Renvoyer à Gestion')->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (Demande $r) => $r->gestion_status !== 'envoyee')
                    ->requiresConfirmation()
                    ->action(function (Demande $r, GestionLeads $gestion) {
                        $ok = $gestion->push($r);
                        Notification::make()->title($ok ? 'Demande envoyée dans APPOLO Gestion' : 'Envoi impossible')
                            ->body($ok ? null : ($r->gestion_error ?: 'Gestion n\'est pas configuré.'))
                            ->{$ok ? 'success' : 'danger'}()->send();
                    }),
                Action::make('renvoyerAppli')->label(fn () => 'Renvoyer à '.Integrations::appliNom())->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (Demande $r) => $r->appli_status !== 'envoyee' && app(EnvoiAppli::class)->configured())
                    ->requiresConfirmation()
                    ->action(function (Demande $r, EnvoiAppli $appli) {
                        $ok = $appli->push($r);
                        Notification::make()->title($ok ? 'Demande reçue par '.Integrations::appliNom() : 'Envoi impossible')
                            ->body($ok ? null : $r->appli_error)
                            ->{$ok ? 'success' : 'danger'}()->send();
                    }),
                DeleteAction::make()->label('Supprimer')
                    ->modalHeading('Supprimer cette demande ?')
                    ->modalDescription(self::AVERTISSEMENT),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Supprimer la sélection')
                        ->modalHeading('Supprimer les demandes sélectionnées ?')
                        ->modalDescription(self::AVERTISSEMENT),
                ]),
            ]);
    }

    /** Rappel affiché avant toute suppression. */
    private const AVERTISSEMENT = 'Pour les messages indésirables ou sans objet. La suppression est définitive ; si la demande est déjà partie dans APPOLO Gestion, l\'opportunité y reste et se supprime là-bas.';

    public static function getPages(): array
    {
        return ['index' => ManageDemandes::route('/')];
    }
}
