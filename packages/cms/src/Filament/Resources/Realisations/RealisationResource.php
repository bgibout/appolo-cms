<?php

namespace Appolo\Cms\Filament\Resources\Realisations;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Filament\Resources\Realisations\Pages\CreateRealisation;
use Appolo\Cms\Filament\Resources\Realisations\Pages\EditRealisation;
use Appolo\Cms\Filament\Resources\Realisations\Pages\ListRealisations;
use Appolo\Cms\Http\Controllers\RealisationController;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Longueur;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Réalisations de la rubrique /realisations (portfolio) : fiche projet en blocs, avec client, année, services, équipe,
 * outils, lien vers le projet en ligne, mise en avant, publication programmée et référencement. Visible dans l'admin
 * seulement si la rubrique est activée (Configuration › Rubriques › Réalisations).
 */
class RealisationResource extends Resource
{
    protected static ?string $model = Realisation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|\UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'réalisation';

    protected static ?string $pluralModelLabel = 'réalisations';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return Realisation::active() && parent::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            View::make('cms::admin.apercu-page'),
            Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Contenu')->icon(Heroicon::OutlinedSquares2x2)->schema([
                    Section::make()->columns(3)->schema([
                        TextInput::make('title')->label('Titre (H1)')->required()->maxLength(160)->live(onBlur: true)->columnSpan(2)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            })->helperText('Le nom du projet, ou ce qu\'il a apporté au client.'),
                        TextInput::make('slug')->label('Adresse')->prefix('/realisations/')->required()->maxLength(120)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                            ->helperText('Minuscules et tirets. À ne plus changer une fois en ligne.'),
                        TextInput::make('client')->label('Client')->maxLength(160),
                        TextInput::make('annee')->label('Année')->numeric()->minValue(1990)->maxValue(2100),
                        TextInput::make('lien')->label('Projet en ligne')->url()->maxLength(255)->placeholder('https://…'),
                        Select::make('services')->label('Services')->multiple()->options(fn () => Realisation::services())->columnSpan(2)
                            ->helperText('Liste réglée dans Configuration › Rubriques › Réalisations ; sert de filtre dans la liste.'),
                        Fields::media('cover_media', 'Image principale'),
                        Textarea::make('chapo')->label('Chapô')->rows(3)->maxLength(400)->columnSpanFull()
                            ->helperText('Le projet en deux ou trois phrases : le besoin du client et ce qui a été fait.'),
                    ]),
                    Builder::make('blocks')->label('Blocs')->hiddenLabel()
                        ->blocks(fn (?Model $record) => Catalogue::builderBlocks($record?->blocks))
                        ->blockPreviews()
                        ->editAction(fn (Action $action) => $action->modalWidth(Width::Full)->modalSubmitActionLabel('Valider')
                            // Filament remplit la fenêtre avec l'état brut du bloc : les listes simples y seraient enveloppées deux fois.
                            ->fillForm(fn (array $arguments, Builder $component): array => $component->getChildSchema($arguments['item'])?->getStateSnapshot() ?? []))
                        ->addAction(fn (Action $action) => $action->modalWidth(Width::Full))
                        ->addBetweenAction(fn (Action $action) => $action->modalWidth(Width::Full))
                        ->blockPickerColumns(3)->blockNumbers(false)
                        ->collapsible()
                        ->cloneable()->reorderableWithDragAndDrop()
                        ->addActionLabel('Ajouter un bloc')->addBetweenActionLabel('Insérer un bloc ici')
                        ->default([]),
                    Section::make('Équipe et outils')->description('Affichés sous le contenu de la fiche.')->collapsible()->columns(2)->schema([
                        Repeater::make('equipe')->label('Équipe du projet')->defaultItems(0)->reorderable()->columns(2)->addActionLabel('Ajouter une personne')
                            ->schema([TextInput::make('nom')->label('Nom')->required()->maxLength(80), TextInput::make('role')->label('Rôle')->maxLength(80)]),
                        TagsInput::make('outils')->label('Outils et technologies')->placeholder('Ajouter un outil'),
                    ]),
                ]),
                Tab::make('Publication')->icon(Heroicon::OutlinedCalendarDays)->schema([
                    Section::make()->columns(2)->schema([
                        Toggle::make('en_avant')->label('Mettre en avant')->helperText('En tête de la liste et du bloc « Dernières réalisations ».')->columnSpanFull(),
                        Select::make('status')->label('Statut')->options(Page::STATUSES)->default('brouillon')->required()->live()->selectablePlaceholder(false),
                        DateTimePicker::make('published_at')->label(fn (Get $get) => $get('status') === 'programmee' ? 'Mise en ligne le' : 'Date de publication affichée')
                            ->seconds(false)->native(false)->displayFormat('d/m/Y H:i')
                            ->required(fn (Get $get) => $get('status') === 'programmee')->visible(fn (Get $get) => $get('status') !== 'brouillon')
                            ->helperText(fn (Get $get) => $get('status') === 'publiee' ? 'Vide : la date du jour.' : null),
                    ]),
                ]),
                Tab::make('Référencement')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    Section::make()->statePath('seo')->columns(2)->schema([
                        TextInput::make('title')->label('Titre pour Google')->maxLength(200)->live(debounce: 400)
                            ->helperText(fn (?string $state) => Longueur::conseil($state, 60, 'du titre').' Vide : titre de la réalisation suivi de « · '.Setting::siteName().' ».'),
                        Textarea::make('description')->label('Description pour Google')->maxLength(320)->rows(2)->live(debounce: 400)
                            ->helperText(fn (?string $state) => Longueur::conseil($state, 155, 'de la description').' Vide : le chapô.'),
                        Fields::media('image_media', 'Image de partage (1200 × 630)'),
                        Toggle::make('noindex')->label('Ne pas indexer cette réalisation')->inline(false),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Titre')->searchable()->weight('medium')->wrap()
                    ->description(fn (Realisation $record) => $record->path()),
                TextColumn::make('client')->label('Client')->searchable()->placeholder('—'),
                TextColumn::make('services')->label('Services')->badge()->formatStateUsing(fn ($state) => Realisation::services()[$state] ?? $state),
                IconColumn::make('en_avant')->label('En avant')->boolean()->trueIcon(Heroicon::Star)->falseIcon(null),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state, Realisation $record) => $state === 'programmee' && $record->published_at
                        ? 'Programmée le '.$record->published_at->format('d/m/Y H:i') : ['brouillon' => 'Brouillon', 'publiee' => 'Publiée'][$state] ?? $state)
                    ->color(fn (string $state) => ['publiee' => 'success', 'programmee' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('published_at')->label('Publication')->date('d/m/Y')->sortable()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(Page::STATUSES),
            ])
            ->recordActions([self::previewAction(), EditAction::make()]);
    }

    public static function previewAction(): Action
    {
        return Action::make('apercu')->label('Aperçu')->icon(Heroicon::OutlinedEye)->color('gray')
            ->url(fn (Realisation $record) => RealisationController::previewUrl($record), shouldOpenInNewTab: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRealisations::route('/'),
            'create' => CreateRealisation::route('/create'),
            'edit' => EditRealisation::route('/{record}/edit'),
        ];
    }

    /** Document HTML de la page entière pour l'aperçu côte à côte, d'après l'état non enregistré du formulaire. */
    public static function apercuDocument(array $etat, ?Model $record): string
    {
        $modele = $record ? $record->replicate() : new Realisation;
        if ($record) {
            // replicate() laisse de côté l'identifiant et les dates : l'aperçu les reprend (« Mis à jour le »).
            foreach ([$record->getKeyName(), $record->getCreatedAtColumn(), $record->getUpdatedAtColumn()] as $colonne) {
                $modele->setAttribute($colonne, $record->getAttribute($colonne));
            }
        }
        $modele->forceFill(Arr::only($etat, $modele->getFillable()));

        return view('cms::realisations.show', RealisationController::viewData($modele, preview: true))->render();
    }
}
