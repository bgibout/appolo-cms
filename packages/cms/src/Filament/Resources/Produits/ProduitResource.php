<?php

namespace Appolo\Cms\Filament\Resources\Produits;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Boutique\Offre;
use Appolo\Cms\Filament\Resources\Produits\Pages\CreateProduit;
use Appolo\Cms\Filament\Resources\Produits\Pages\EditProduit;
use Appolo\Cms\Filament\Resources\Produits\Pages\ListProduits;
use Appolo\Cms\Http\Controllers\BoutiqueController;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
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
use Filament\Schemas\Components\Text;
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
 * Fiches produits de la boutique : textes, photos, caractéristiques, blocs et référencement rédigés ici ; l'article
 * d'APPOLO Gestion (code) donne le prix, le stock et l'offre avec abonnement. Visible si le module est activé.
 */
class ProduitResource extends Resource
{
    protected static ?string $model = Produit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'produit';

    protected static ?string $pluralModelLabel = 'produits';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Produit::active() && parent::canAccess();
    }

    /** @return array<string, string> articles de la gestion à relier : « code · intitulé » */
    public static function articlesGestion(): array
    {
        return collect(CatalogueGestion::articles())->mapWithKeys(fn (array $a, string $sku) => [$sku => $sku.' · '.($a['label'] ?? '')])->sort()->all();
    }

    /** Ce que la gestion dit de l'article choisi, sous le choix. */
    public static function resumeGestion(?string $sku): string
    {
        if (blank($sku)) {
            return 'Choisissez l\'article de la gestion : il donne le prix, le stock et l\'offre avec abonnement.';
        }
        if (! CatalogueGestion::configure()) {
            return 'Liaison avec la gestion à régler : Configuration › Modules › Boutique en ligne.';
        }
        $article = CatalogueGestion::article($sku);
        if ($article === null) {
            return 'Article absent de la gestion, ou pas « Vendu en ligne » : la fiche n\'est pas en vente.';
        }
        $offre = Offre::pour((new Produit)->forceFill(['sku' => $sku]), new ClientBoutique);
        $morceaux = array_filter([
            $offre['prix'] ? 'Prix public '.$offre['prix'] : 'Réservé aux pros',
            'prix pro '.Offre::euros((string) ($article['pro_price_ht'] ?? '0')).' HT',
            $offre['abonnement'] ? 'abonnement '.$offre['abonnement']['mensualite'].' / mois, entrée '.$offre['abonnement']['entree'].', '.($offre['abonnement']['engagement'] ? $offre['abonnement']['engagement'].' mois d\'engagement' : 'sans engagement') : null,
            'disponible : '.(int) ($article['available'] ?? 0),
        ]);

        return ucfirst(implode(' · ', $morceaux)).'.';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            View::make('cms::admin.apercu-page'),
            Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Contenu')->icon(Heroicon::OutlinedSquares2x2)->schema([
                    Section::make()->columns(3)->schema([
                        Select::make('sku')->label('Article de la gestion')->required()->searchable()->live()->columnSpan(2)
                            ->options(fn () => self::articlesGestion())
                            ->getOptionLabelUsing(fn ($value) => self::articlesGestion()[$value] ?? $value.' (absent de la gestion)')
                            ->unique(ignoreRecord: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                if (blank($get('title')) && ($article = CatalogueGestion::article($state))) {
                                    $set('title', $article['label'] ?? '');
                                    $set('slug', Str::slug((string) ($article['label'] ?? '')));
                                }
                            }),
                        Select::make('categorie_id')->label('Catégorie')->required()
                            ->options(fn () => ProduitCategorie::query()->orderBy('ordre')->orderBy('title')->pluck('title', 'id')->all()),
                        Text::make(fn (Get $get) => self::resumeGestion($get('sku')))->columnSpanFull(),
                        TextInput::make('title')->label('Nom du produit (H1)')->required()->maxLength(160)->live(onBlur: true)->columnSpan(2)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')->label('Adresse')->prefix('/boutique/…/')->required()->maxLength(120)
                            ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                            ->helperText('Minuscules et tirets. À ne plus changer une fois en ligne.'),
                        Textarea::make('chapo')->label('Chapô')->rows(3)->maxLength(400)->columnSpanFull()
                            ->helperText('Le produit en deux ou trois phrases : à quoi il sert, pour qui.'),
                        Repeater::make('photos')->label('Photos')->simple(Fields::media('photo', 'Photo'))->reorderable()->defaultItems(0)
                            ->addActionLabel('Ajouter une photo')->columnSpanFull()->grid(2)
                            ->helperText('La première sert de vignette dans les listes et de photo principale de la fiche.'),
                        Repeater::make('caracteristiques')->label('Caractéristiques')->columns(2)->reorderable()->defaultItems(0)->columnSpanFull()
                            ->addActionLabel('Ajouter une caractéristique')
                            ->schema([TextInput::make('libelle')->label('Caractéristique')->required()->maxLength(80), TextInput::make('valeur')->label('Valeur')->required()->maxLength(200)]),
                        TextInput::make('marque')->label('Marque')->maxLength(120)
                            ->helperText('Vide : le nom du site (données lues par les moteurs de recherche).'),
                        TextInput::make('conditionnement')->label('Unités par lot vendu')->integer()->minValue(1)->maxValue(100000)
                            ->helperText('Un carton de 30 : 30. Le prix à l\'unité s\'affiche en plus. Vide : vendu à l\'unité.'),
                        TextInput::make('unite')->label('Nom des unités')->maxLength(60)->placeholder('éthylotests')
                            ->helperText('Au pluriel : « Lot de 30 éthylotests ».'),
                        Repeater::make('formules')->label('Formules côte à côte')->columns(2)->reorderable()->defaultItems(0)->columnSpanFull()
                            ->addActionLabel('Ajouter une formule')
                            ->helperText('Pour présenter plusieurs articles de la gestion sur la même fiche (achat, abonnement…). Vide : la fiche vend son propre code.')
                            ->schema([
                                TextInput::make('titre')->label('Titre de la formule')->required()->maxLength(80),
                                TextInput::make('sku')->label('Code de l\'article dans la gestion')->required()->maxLength(60),
                                Textarea::make('points')->label('Ce qu\'elle comprend (une ligne par point)')->rows(3)->maxLength(800)->columnSpanFull(),
                            ]),
                        Repeater::make('options')->label('Options')->columns(2)->reorderable()->defaultItems(0)->columnSpanFull()
                            ->addActionLabel('Ajouter une option')
                            ->helperText('Articles de la gestion pris en plus, une fois : une case à cocher dans chaque formule, prix lu dans la gestion.')
                            ->schema([
                                TextInput::make('titre')->label('Titre de l\'option')->required()->maxLength(80),
                                TextInput::make('sku')->label('Code de l\'article dans la gestion')->required()->maxLength(60),
                                Textarea::make('description')->label('Explication (une phrase)')->rows(2)->maxLength(300)->columnSpanFull(),
                            ]),
                    ]),
                    Builder::make('blocks')->label('Blocs')->hiddenLabel()
                        ->blocks(fn (?Model $record) => Catalogue::builderBlocks($record?->blocks))
                        ->blockPreviews()
                        ->editAction(fn (Action $action) => $action->modalWidth(Width::Full)->modalSubmitActionLabel('Valider')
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
                        Toggle::make('en_avant')->label('Mettre en avant')->helperText('En tête de sa catégorie et du bloc « Produits ».'),
                        TextInput::make('ordre')->label('Ordre dans la catégorie')->numeric()->minValue(0)->default(0),
                        Select::make('status')->label('Statut')->options(Page::STATUSES)->default('brouillon')->required()->live()->selectablePlaceholder(false),
                        DateTimePicker::make('published_at')->label(fn (Get $get) => $get('status') === 'programmee' ? 'Mise en ligne le' : 'Date de publication')
                            ->seconds(false)->native(false)->displayFormat('d/m/Y H:i')
                            ->required(fn (Get $get) => $get('status') === 'programmee')->visible(fn (Get $get) => $get('status') !== 'brouillon')
                            ->helperText(fn (Get $get) => $get('status') === 'publiee' ? 'Vide : la date du jour.' : null),
                    ]),
                ]),
                Tab::make('Référencement')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    Section::make()->statePath('seo')->columns(2)->schema([
                        TextInput::make('title')->label('Titre pour Google')->maxLength(200)->live(debounce: 400)
                            ->helperText(fn (?string $state) => Longueur::conseil($state, 60, 'du titre').' Vide : nom du produit suivi de « · '.Setting::siteName().' ».'),
                        Textarea::make('description')->label('Description pour Google')->maxLength(320)->rows(2)->live(debounce: 400)
                            ->helperText(fn (?string $state) => Longueur::conseil($state, 155, 'de la description').' Vide : le chapô.'),
                        Fields::media('image_media', 'Image de partage (1200 × 630)'),
                        Toggle::make('noindex')->label('Ne pas indexer ce produit')->inline(false),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->label('Produit')->searchable()->weight('medium')->wrap()
                    ->description(fn (Produit $record) => $record->path()),
                TextColumn::make('sku')->label('Code')->searchable(),
                TextColumn::make('categorie.title')->label('Catégorie')->placeholder('—'),
                TextColumn::make('gestion')->label('Dans la gestion')->badge()
                    ->state(fn (Produit $record) => match (true) {
                        ! CatalogueGestion::configure() => 'Liaison à régler',
                        $record->article() === null => 'Pas en vente',
                        default => Offre::pour($record)['prix'] ?? 'Prix pro',
                    })
                    ->color(fn (Produit $record) => $record->article() === null ? 'danger' : 'success'),
                IconColumn::make('en_avant')->label('En avant')->boolean()->trueIcon(Heroicon::Star)->falseIcon(null),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state, Produit $record) => $state === 'programmee' && $record->published_at
                        ? 'Programmée le '.$record->published_at->format('d/m/Y H:i') : ['brouillon' => 'Brouillon', 'publiee' => 'Publiée'][$state] ?? $state)
                    ->color(fn (string $state) => ['publiee' => 'success', 'programmee' => 'warning'][$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('categorie_id')->label('Catégorie')->relationship('categorie', 'title'),
                SelectFilter::make('status')->label('Statut')->options(Page::STATUSES),
            ])
            ->recordActions([self::previewAction(), EditAction::make()]);
    }

    public static function previewAction(): Action
    {
        return Action::make('apercu')->label('Aperçu')->icon(Heroicon::OutlinedEye)->color('gray')
            ->url(fn (Produit $record) => BoutiqueController::previewUrl($record), shouldOpenInNewTab: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProduits::route('/'),
            'create' => CreateProduit::route('/create'),
            'edit' => EditProduit::route('/{record}/edit'),
        ];
    }

    /** Document HTML de la fiche pour l'aperçu côte à côte, d'après l'état non enregistré du formulaire. */
    public static function apercuDocument(array $etat, ?Model $record): string
    {
        $modele = $record ? $record->replicate() : new Produit;
        if ($record) {
            foreach ([$record->getKeyName(), $record->getCreatedAtColumn(), $record->getUpdatedAtColumn()] as $colonne) {
                $modele->setAttribute($colonne, $record->getAttribute($colonne));
            }
        }
        $modele->forceFill(Arr::only($etat, $modele->getFillable()));
        $modele->setRelation('categorie', ProduitCategorie::query()->find($modele->categorie_id));

        return view('cms::boutique.produit', BoutiqueController::viewData($modele, preview: true))->render();
    }
}
