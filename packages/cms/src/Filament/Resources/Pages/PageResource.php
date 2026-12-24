<?php

namespace Appolo\Cms\Filament\Resources\Pages;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Filament\Resources\Pages\Pages\CreatePage;
use Appolo\Cms\Filament\Resources\Pages\Pages\EditPage;
use Appolo\Cms\Filament\Resources\Pages\Pages\ListPages;
use Appolo\Cms\Filament\Resources\Pages\RelationManagers\RevisionsRelationManager;
use Appolo\Cms\Http\Controllers\PageController;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Longueur;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** Pages du site composées de blocs : contenu, publication, référencement, révisions. */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|\UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'page';

    protected static ?string $pluralModelLabel = 'pages';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            View::make('cms::admin.apercu-page'),
            Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Contenu')->icon(Heroicon::OutlinedSquares2x2)->schema([
                    Section::make()->columns(3)->schema([
                        TextInput::make('title')->label('Titre de la page')->required()->maxLength(160)->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && blank($get('slug')) && ! $get('is_home')) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            })->helperText('Nom de la page dans l\'admin et les menus.'),
                        Select::make('parent_id')->label('Page parente')->searchable()->live()
                            ->options(fn (?Page $record) => Page::query()->where('is_home', false)->when($record, fn ($q) => $q->whereKeyNot($record->id))->orderBy('path')->pluck('path', 'id')->all())
                            ->hidden(fn (Get $get) => (bool) $get('is_home')),
                        TextInput::make('slug')->label('Adresse')->maxLength(120)
                            ->prefix(fn (Get $get) => ($get('parent_id') && ($parent = Page::find($get('parent_id')))) ? $parent->path.'/' : '/')
                            ->required(fn (Get $get) => ! $get('is_home'))->hidden(fn (Get $get) => (bool) $get('is_home'))
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*)*$/')
                            ->rule(fn (Get $get, ?Page $record) => function (string $attribute, $value, \Closure $fail) use ($get, $record) {
                                $page = new Page(['slug' => $value, 'parent_id' => $get('parent_id')]);
                                if (Page::where('path', $page->computePath())->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists()) {
                                    $fail('Une autre page a déjà cette adresse.');
                                }
                            })
                            ->helperText('Minuscules et tirets (« guides/tutos » range la page sous une rubrique). Si vous la changez, l\'ancienne adresse est redirigée automatiquement.'),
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
                ]),
                Tab::make('Publication')->icon(Heroicon::OutlinedCalendarDays)->schema([
                    Section::make()->columns(2)->schema([
                        Select::make('status')->label('Statut')->options(Page::STATUSES)->default('brouillon')->required()->live()->selectablePlaceholder(false),
                        DateTimePicker::make('published_at')->label('Mise en ligne le')->seconds(false)->native(false)->displayFormat('d/m/Y H:i')
                            ->required(fn (Get $get) => $get('status') === 'programmee')->visible(fn (Get $get) => $get('status') === 'programmee'),
                        Toggle::make('is_home')->label('Page d\'accueil')->live()->disabled(fn (?Page $record) => (bool) $record?->is_home)
                            ->helperText('Une seule page d\'accueil, à l\'adresse /.'),
                    ]),
                ]),
                Tab::make('Référencement')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    Section::make()->statePath('seo')->columns(2)->schema([
                        TextInput::make('title')->label('Titre pour Google')->maxLength(200)->live(debounce: 400)
                            ->helperText(fn (?string $state) => Longueur::conseil($state, 60, 'du titre').' Vide : titre de la page suivi de « · '.Setting::siteName().' ».'),
                        TextInput::make('canonical')->label('Adresse canonique')->url()->maxLength(255)->helperText('Seulement si le contenu existe à une autre adresse.'),
                        Textarea::make('description')->label('Description pour Google')->maxLength(320)->rows(2)->live(debounce: 400)->columnSpanFull()
                            ->helperText(fn (?string $state) => Longueur::conseil($state, 155, 'de la description').' Reprise aussi par le bloc « Liens vers des pages », sauf résumé court.'),
                        TextInput::make('resume')->label('Résumé court')->maxLength(200)->columnSpanFull()
                            ->helperText('Texte de la carte de cette page dans le bloc « Liens vers des pages ». Vide : la description ci-dessus.'),
                        Fields::media('image_media', 'Image de partage (1200 × 630)'),
                        Toggle::make('noindex')->label('Ne pas indexer cette page')->inline(false),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('path')
            ->columns([
                TextColumn::make('title')->label('Titre')->searchable()->weight('medium')
                    ->description(fn (Page $record) => $record->path),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state, Page $record) => $state === 'programmee' && $record->published_at
                        ? 'Programmée le '.$record->published_at->format('d/m/Y H:i') : Page::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => ['publiee' => 'success', 'programmee' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('blocks')->label('Blocs')->state(fn (Page $record) => count($record->blocks ?? []))->alignCenter(),
                TextColumn::make('updated_at')->label('Modifiée')->since()->sortable()
                    ->description(fn (Page $record) => $record->editor?->name),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(Page::STATUSES),
            ])
            ->recordActions([
                self::previewAction(),
                EditAction::make(),
            ]);
    }

    public static function previewAction(): Action
    {
        return Action::make('apercu')->label('Aperçu')->icon(Heroicon::OutlinedEye)->color('gray')
            ->url(fn (Page $record) => URL::temporarySignedRoute('pages.preview', now()->addHour(), $record), shouldOpenInNewTab: true);
    }

    public static function duplicateAction(): Action
    {
        return Action::make('dupliquer')->label('Dupliquer')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
            ->requiresConfirmation()->modalDescription('Une copie en brouillon est créée, avec les mêmes blocs.')
            ->action(function (Page $record, $livewire) {
                $copy = $record->duplicate();
                Notification::make()->success()->title('Page dupliquée')->send();
                $livewire->redirect(self::getUrl('edit', ['record' => $copy]));
            });
    }

    public static function getRelations(): array
    {
        return [RevisionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }

    /** Document HTML de la page entière pour l'aperçu côte à côte, d'après l'état non enregistré du formulaire. */
    public static function apercuDocument(array $etat, ?Model $record): string
    {
        $modele = $record ? $record->replicate() : new Page;
        if ($record) {
            // replicate() laisse de côté l'identifiant et les dates : l'aperçu les reprend (« Mis à jour le »).
            foreach ([$record->getKeyName(), $record->getCreatedAtColumn(), $record->getUpdatedAtColumn()] as $colonne) {
                $modele->setAttribute($colonne, $record->getAttribute($colonne));
            }
        }
        $modele->forceFill(Arr::only($etat, $modele->getFillable()));

        return view('cms::page', PageController::viewData($modele, preview: true))->render();
    }
}
