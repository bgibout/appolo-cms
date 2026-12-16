<?php

namespace Appolo\Cms\Filament\Resources\ProduitCategories;

use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Filament\Resources\ProduitCategories\Pages\ManageProduitCategories;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Support\Longueur;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** Catégories de la boutique (/boutique/{adresse}) : titre, chapô, image, ordre glissé, référencement. */
class ProduitCategorieResource extends Resource
{
    protected static ?string $model = ProduitCategorie::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Boutique';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'catégorie';

    protected static ?string $pluralModelLabel = 'catégories';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return Produit::active() && parent::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label('Titre (H1)')->required()->maxLength(120)->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                    if ($operation === 'create' && blank($get('slug'))) {
                        $set('slug', Str::slug((string) $state));
                    }
                }),
            TextInput::make('slug')->label('Adresse')->prefix('/boutique/')->required()->maxLength(80)
                ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                ->notIn(['panier', 'commande', 'abonnement'])->validationMessages(['not_in' => 'Adresse réservée par la boutique.']),
            Textarea::make('chapo')->label('Présentation')->rows(3)->maxLength(400)->columnSpanFull(),
            Fields::media('cover_media', 'Image'),
            Toggle::make('active')->label('Visible sur le site')->default(true)->inline(false),
            Toggle::make('pros')->label('Réservée aux pros')->inline(false)
                ->helperText('Absente de la boutique publique (tuiles, blocs « Produits »), montrée dans l\'espace pro et à un compte pro connecté. Les fiches restent joignables par leur adresse.'),
            Section::make('Référencement')->statePath('seo')->columns(2)->columnSpanFull()->collapsed()->schema([
                TextInput::make('title')->label('Titre pour Google')->maxLength(200)->live(debounce: 400)
                    ->helperText(fn (?string $state) => Longueur::conseil($state, 60, 'du titre')),
                Textarea::make('description')->label('Description pour Google')->maxLength(320)->rows(2)->live(debounce: 400)
                    ->helperText(fn (?string $state) => Longueur::conseil($state, 155, 'de la description').' Vide : la présentation.'),
                Fields::media('image_media', 'Image de partage (1200 × 630)'),
                Toggle::make('noindex')->label('Ne pas indexer cette catégorie')->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')->reorderable('ordre')
            ->columns([
                TextColumn::make('title')->label('Catégorie')->weight('medium')->description(fn (ProduitCategorie $record) => $record->path()),
                TextColumn::make('produits_count')->label('Fiches')->counts('produits'),
                IconColumn::make('active')->label('Visible')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()
                ->modalDescription('Les fiches de la catégorie restent, sans catégorie : elles ne sont plus en ligne tant qu\'on ne leur en donne pas une autre.')]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProduitCategories::route('/')];
    }
}
