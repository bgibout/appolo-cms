<?php

namespace Appolo\Cms\Filament\Resources\Guides;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Filament\Resources\Guides\Pages\CreateGuide;
use Appolo\Cms\Filament\Resources\Guides\Pages\EditGuide;
use Appolo\Cms\Filament\Resources\Guides\Pages\ListGuides;
use Appolo\Cms\Http\Controllers\GuideController;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Longueur;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/** Guides de la rubrique /guides : rédigés en blocs, avec catégorie, chapô, FAQ, publication programmée et référencement. */
class GuideResource extends Resource
{
    protected static ?string $model = Guide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|\UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'guide';

    protected static ?string $pluralModelLabel = 'guides';

    protected static ?int $navigationSort = 2;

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
                            })->helperText('La question à laquelle le guide répond, dans les mots du lecteur.'),
                        Select::make('categorie')->label('Catégorie')->options(Guide::categories())->required(),
                        TextInput::make('slug')->label('Adresse')->prefix(fn () => Guide::racine().'/')->required()->maxLength(120)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                            ->helperText('Minuscules et tirets. À ne plus changer une fois le guide en ligne.'),
                        TextInput::make('author')->label('Auteur')->maxLength(120)->placeholder(Guide::defaultAuthor()),
                        Fields::media('cover_media', 'Image de couverture'),
                        Textarea::make('chapo')->label('Chapô')->rows(3)->maxLength(400)->columnSpanFull()
                            ->helperText('La réponse directe, en deux ou trois phrases : c\'est souvent ce que Google reprend.'),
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
                    Section::make('Questions fréquentes')->description('Affichées en fin de guide et balisées pour Google (FAQPage). Un appel à la démo suit, sauf si le guide a déjà un bloc « Appel à l\'action ».')
                        ->collapsible()->schema([
                            Repeater::make('faq')->hiddenLabel()->defaultItems(0)->reorderable()->collapsible()
                                ->itemLabel(fn (array $state) => $state['question'] ?? null)->addActionLabel('Ajouter une question')
                                ->schema([
                                    TextInput::make('question')->label('Question')->required()->maxLength(200),
                                    Textarea::make('reponse')->label('Réponse')->required()->rows(3)->maxLength(1200),
                                ]),
                        ]),
                ]),
                Tab::make('Publication')->icon(Heroicon::OutlinedCalendarDays)->schema([
                    Section::make()->columns(2)->schema([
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
                            ->helperText(fn (?string $state) => Longueur::conseil($state, 60, 'du titre').' Vide : titre du guide suivi de « · '.Setting::siteName().' ».'),
                        Textarea::make('description')->label('Description pour Google')->maxLength(320)->rows(2)->live(debounce: 400)
                            ->helperText(fn (?string $state) => Longueur::conseil($state, 155, 'de la description').' Vide : le chapô.'),
                        Fields::media('image_media', 'Image de partage (1200 × 630)'),
                        Toggle::make('noindex')->label('Ne pas indexer ce guide')->inline(false),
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
                    ->description(fn (Guide $record) => $record->path()),
                TextColumn::make('categorie')->label('Catégorie')->formatStateUsing(fn ($state) => Guide::categories()[$state] ?? $state),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state, Guide $record) => $state === 'programmee' && $record->published_at
                        ? 'Programmé le '.$record->published_at->format('d/m/Y H:i') : ['brouillon' => 'Brouillon', 'publiee' => 'Publié'][$state] ?? $state)
                    ->color(fn (string $state) => ['publiee' => 'success', 'programmee' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('published_at')->label('Publication')->date('d/m/Y')->sortable()->placeholder('—'),
                TextColumn::make('updated_at')->label('Modifié')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('categorie')->label('Catégorie')->options(Guide::categories()),
                SelectFilter::make('status')->label('Statut')->options(Page::STATUSES),
            ])
            ->recordActions([self::previewAction(), EditAction::make()]);
    }

    public static function previewAction(): Action
    {
        return Action::make('apercu')->label('Aperçu')->icon(Heroicon::OutlinedEye)->color('gray')
            ->url(fn (Guide $record) => GuideController::previewUrl($record), shouldOpenInNewTab: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGuides::route('/'),
            'create' => CreateGuide::route('/create'),
            'edit' => EditGuide::route('/{record}/edit'),
        ];
    }

    /** Document HTML de la page entière pour l'aperçu côte à côte, d'après l'état non enregistré du formulaire. */
    public static function apercuDocument(array $etat, ?Model $record): string
    {
        $modele = $record ? $record->replicate() : new Guide;
        if ($record) {
            // replicate() laisse de côté l'identifiant et les dates : l'aperçu les reprend (« Mis à jour le »).
            foreach ([$record->getKeyName(), $record->getCreatedAtColumn(), $record->getUpdatedAtColumn()] as $colonne) {
                $modele->setAttribute($colonne, $record->getAttribute($colonne));
            }
        }
        $modele->forceFill(Arr::only($etat, $modele->getFillable()));

        return view('cms::guides.show', GuideController::viewData($modele, preview: true))->render();
    }
}
