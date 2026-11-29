<?php

namespace Appolo\Cms\Filament\Resources\Redirects;

use Appolo\Cms\Filament\Resources\Redirects\Pages\ManageRedirects;
use Appolo\Cms\Models\Redirect;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Redirections des anciennes adresses. Réservé aux administrateurs. */
class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'redirection';

    protected static ?string $pluralModelLabel = 'redirections';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('from_path')->label('Ancienne adresse')->required()->maxLength(255)->placeholder('/page/tarifs')
                ->rule('regex:/^\//')->unique(ignoreRecord: true),
            TextInput::make('to_path')->label('Nouvelle adresse')->required()->maxLength(500)->placeholder('/tarifs ou https://…')
                ->rule('regex:/^(\/|https?:\/\/)/')->different('from_path'),
            Select::make('status_code')->label('Type')->options([301 => 'Définitive (301)', 302 => 'Temporaire (302)'])->default(301)->required(),
            TextInput::make('note')->label('Note')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('from_path')
            ->columns([
                TextColumn::make('from_path')->label('Ancienne adresse')->searchable()->fontFamily('mono'),
                TextColumn::make('to_path')->label('Nouvelle adresse')->searchable()->fontFamily('mono'),
                TextColumn::make('status_code')->label('Type')->badge(),
                TextColumn::make('hits')->label('Visites')->sortable()->alignEnd(),
                TextColumn::make('last_hit_at')->label('Dernière')->since()->placeholder('—'),
                TextColumn::make('note')->label('Note')->toggleable()->wrap(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->headerActions([
                Action::make('importer')->label('Coller une liste')->icon(Heroicon::OutlinedClipboardDocumentList)->color('gray')
                    ->modalDescription('Une redirection par ligne : ancienne adresse, nouvelle adresse, et 302 en fin de ligne si elle est temporaire. Une ancienne adresse déjà présente est mise à jour.')
                    ->schema([
                        Textarea::make('liste')->label('Redirections')->required()->rows(12)->placeholder("/page/sites-web /sur-mesure/sites-web\n/projet/invest-in-pau /realisations/invest-in-pau"),
                        TextInput::make('note')->label('Note sur chaque redirection')->maxLength(255)->placeholder('Refonte 2026'),
                    ])
                    ->action(function (array $data): void {
                        $bilan = Redirect::importerListe($data['liste'], filled($data['note'] ?? null) ? $data['note'] : null);
                        $notification = Notification::make()->title($bilan['ajoutees'].' ajoutée(s), '.$bilan['modifiees'].' mise(s) à jour');
                        if ($bilan['refusees']) {
                            $notification->warning()->body('Lignes refusées : '.implode(' · ', array_slice($bilan['refusees'], 0, 10)))->persistent();
                        } else {
                            $notification->success();
                        }
                        $notification->send();
                    }),
                CreateAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRedirects::route('/')];
    }
}
