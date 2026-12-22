<?php

namespace Appolo\Cms\Filament\Resources\Menus;

use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Filament\Resources\Menus\Pages\EditMenu;
use Appolo\Cms\Filament\Resources\Menus\Pages\ListMenus;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Menus des emplacements fixes du site (en-tête, pied de page, barre légale), sous-menus sur un niveau. */
class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|\UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'menu';

    protected static ?string $pluralModelLabel = 'menus';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                TextInput::make('name')->label('Titre affiché')->required()->maxLength(80)
                    ->helperText('Sert de titre aux colonnes du pied de page.'),
                Repeater::make('items')->label('Éléments')->schema(self::itemSchema(true))
                    ->reorderableWithDragAndDrop()->collapsible()->collapsed()->cloneable()
                    ->itemLabel(fn (array $state) => self::itemLabel($state))
                    ->addActionLabel('Ajouter un élément')->default([]),
            ]),
        ]);
    }

    /** Champs d'un élément de menu ; les sous-éléments reprennent les mêmes champs, sans nouveau niveau. */
    private static function itemSchema(bool $withChildren): array
    {
        $fields = [
            Grid::make(3)->schema([
                Select::make('type')->label('Type')->options(Menu::TYPES)->default('page')->required()->live()->selectablePlaceholder(false),
                Select::make('page_id')->label('Page')->searchable()
                    ->options(fn () => Page::query()->orderBy('path')->get()->mapWithKeys(fn (Page $p) => [$p->id => $p->title.' ('.$p->path.')'])->all())
                    ->required(fn (Get $get) => $get('type') === 'page')
                    ->visible(fn (Get $get) => in_array($get('type'), ['page', 'bouton', 'ancre'], true))
                    ->helperText(fn (Get $get) => $get('type') === 'ancre' ? 'Facultatif : sans page, l\'ancre vise la page affichée.' : 'L\'adresse suit si la page change d\'adresse. Une page hors ligne n\'apparaît pas.'),
                TextInput::make('url')->label(fn (Get $get) => $get('type') === 'ancre' ? 'Ancre' : 'Adresse')->maxLength(500)
                    ->prefix(fn (Get $get) => $get('type') === 'ancre' ? '#' : null)
                    ->required(fn (Get $get) => in_array($get('type'), ['ancre', 'externe'], true))
                    ->visible(fn (Get $get) => $get('type') !== 'page')
                    ->helperText(fn (Get $get) => $get('type') === 'bouton' ? 'Si aucune page n\'est choisie.' : null),
                TextInput::make('label')->label('Libellé')->maxLength(60)
                    ->required(fn (Get $get) => $get('type') !== 'page')->helperText('Vide pour une page : son titre.'),
                TextInput::make('description')->label('Description courte')->maxLength(100)->helperText('Affichée dans les sous-menus.'),
                Fields::icon(),
                Toggle::make('nouvel_onglet')->label('Nouvel onglet'),
                Toggle::make('masque')->label('Masquer'),
            ]),
        ];
        if (! $withChildren) {
            $fields[] = Fields::media('media', 'Image du grand menu')->helperText('Affichée à côté de la liste quand la ligne est survolée (ordinateur). Sans effet dans un sous-menu simple.');
        }
        if ($withChildren) {
            $fields[] = Grid::make(2)->schema([
                Toggle::make('grand')->label('Grand menu')->live()->helperText('Menu principal : le sous-menu s\'ouvre sur toute la largeur, avec les noms en liste et l\'image de la ligne survolée. Au téléphone, il se déplie.'),
                TextInput::make('tout_libelle')->label('Lien vers la page complète')->maxLength(60)->placeholder('Tous les secteurs')->visible(fn (Get $get) => (bool) $get('grand')),
            ]);
            $fields[] = Repeater::make('enfants')->label('Sous-menu')->schema(self::itemSchema(false))
                ->reorderableWithDragAndDrop()->collapsible()->collapsed()
                ->itemLabel(fn (array $state) => self::itemLabel($state))
                ->addActionLabel('Ajouter un sous-élément')->default([]);
        }

        return $fields;
    }

    private static function itemLabel(array $state): string
    {
        $label = $state['label'] ?? null ?: (isset($state['page_id']) ? Page::find($state['page_id'])?->title : null) ?: 'Nouvel élément';

        return $label.' · '.(Menu::TYPES[$state['type'] ?? 'page'] ?? '').(! empty($state['masque']) ? ' (masqué)' : '');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([
                TextColumn::make('location')->label('Emplacement')->formatStateUsing(fn (string $state) => Menu::LOCATIONS[$state] ?? $state)->weight('medium'),
                TextColumn::make('name')->label('Titre'),
                TextColumn::make('items')->label('Éléments')->state(fn (Menu $record) => count($record->items ?? []))->alignCenter(),
                TextColumn::make('updated_at')->label('Modifié')->since(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
