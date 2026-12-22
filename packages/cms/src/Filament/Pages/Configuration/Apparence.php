<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Support\Theme;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/** Configuration › Apparence : thème (préréglage, couleurs, polices, arrondis) et blocs proposés aux rédacteurs. */
class Apparence extends PageDeReglages
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $title = 'Apparence';

    protected static ?string $slug = 'configuration/apparence';

    protected static ?int $navigationSort = 2;

    /** Sélecteurs de couleur d'un mode, avec la valeur du préréglage en indication. */
    private static function colorFields(string $mode): array
    {
        return collect(Theme::COULEURS)->map(fn (string $label, string $token) => ColorPicker::make($token)->label($label)
            ->rule('regex:/^#[0-9a-fA-F]{6}$/')
            ->placeholder(fn (Get $get) => Theme::PRESETS[$get('../preset') ?? 'appolo'][$mode][$token] ?? null))->values()->all();
    }

    protected function sections(): array
    {
        return [
            Section::make('Thème')->statePath('theme')->columns(3)
                ->description('Couleurs, polices et arrondis du site. Une couleur laissée vide reprend celle du préréglage.')->schema([
                    Select::make('preset')->label('Préréglage')->options(Theme::presetOptions())->default('appolo')->selectablePlaceholder(false)->live(),
                    Select::make('mode')->label('Affichage')->options(Theme::MODES)->default('auto')->selectablePlaceholder(false),
                    Select::make('rayon')->label('Arrondi des cartes')->options(Theme::RAYONS)->placeholder('Celui du préréglage'),
                    Select::make('police_titres')->label('Police des titres')->options(fn (Get $get) => Theme::fontOptions(['polices' => (array) $get('polices')]))->placeholder('Celle du préréglage'),
                    Select::make('police_texte')->label('Police du texte')->options(fn (Get $get) => Theme::fontOptions(['polices' => (array) $get('polices')]))->placeholder('Celle du préréglage'),
                    Select::make('police_etiquettes')->label('Police des surtitres')->options(fn (Get $get) => Theme::fontOptions(['polices' => (array) $get('polices')]))->placeholder('Celle du préréglage'),
                    Select::make('boutons')->label('Forme des boutons')->options(Theme::BOUTONS)->placeholder('Celle du préréglage'),
                    Select::make('allure')->label('Allure')->options(Theme::ALLURES)->placeholder('Celle du préréglage')
                        ->helperText('Affirmée : titres très gras, grands boutons. Sobre : plus léger, cadres clairs.'),
                    Repeater::make('polices')->label('Polices du site')->columns(3)->columnSpanFull()->defaultItems(0)->addActionLabel('Déposer une police')->live()
                        ->helperText('Une police propre à ce site, au format woff2 (variable de préférence, une graisse sinon). Elle se choisit ensuite dans les listes ci-dessus et part avec le paquet de site.')
                        ->schema([
                            TextInput::make('nom')->label('Nom')->required()->maxLength(40)->rule('regex:/^[\pL\pN \-]+$/u')->placeholder('Ma police'),
                            Select::make('famille')->label('Famille de repli')->options(array_map(fn (array $f) => $f['label'], Theme::FAMILLES))->default('sans')->selectablePlaceholder(false),
                            FileUpload::make('fichier')->label('Fichier woff2')->required()->disk('public')->directory('polices')->visibility('public')
                                ->acceptedFileTypes(['font/woff2', 'application/font-woff2', 'application/octet-stream'])->rule('extensions:woff2')->maxSize(2048),
                        ]),
                    Fieldset::make('Couleurs en thème clair')->statePath('clair')->columns(4)->columnSpanFull()->schema(self::colorFields('clair')),
                    Fieldset::make('Couleurs en thème sombre')->statePath('sombre')->columns(4)->columnSpanFull()->schema(self::colorFields('sombre')),
                ]),
            Section::make('Pages')->schema([
                Toggle::make('animations')->label('Animer les titres et les images')
                    ->helperText('Au défilement : titres révélés mot à mot, photos dévoilées, cartes l\'une après l\'autre, photos de fond plus lentes que la page. Rien ne bouge sur un appareil réglé pour réduire les animations. Un bloc peut en être exclu (Affichage › Sans animation).'),
                Toggle::make('captures_agrandir')->label('Agrandir les captures au clic')
                    ->helperText('Un clic sur une capture d\'écran l\'ouvre en grand ; Échap ou un clic à côté la ferme.'),
                Toggle::make('entete_sombre')->label('En-tête sur fond sombre')
                    ->helperText('Couleurs du pied de page (fond « profond ») et logo négatif s\'il est déposé.'),
                Select::make('pages_entete')->label('En-tête des pages sans visuel')->selectablePlaceholder(false)->default('colonne')
                    ->options(['colonne' => 'Dans une colonne de lecture', 'large' => 'Sur toute la largeur, comme une réalisation'])
                    ->helperText('Pleine largeur : titre et chapô s\'étendent sur la page, et le texte qui suit l\'en-tête aussi.'),
            ]),
            Section::make('Blocs proposés')
                ->description('Les blocs que les rédacteurs peuvent ajouter. Un bloc décoché reste affiché dans les pages qui l\'emploient déjà. Les blocs d\'un module désactivé (Configuration › Modules) ne sont pas proposés.')->schema([
                    CheckboxList::make('blocs')->hiddenLabel()->columns(3)->bulkToggleable()
                        ->options(fn () => collect(Catalogue::BLOCKS)->mapWithKeys(fn (string $b) => [$b::name() => $b::label()])->all())
                        ->afterStateHydrated(fn (CheckboxList $component, $state) => $component->state($state ?? array_map(fn (string $b) => $b::name(), Catalogue::BLOCKS))),
                ]),
        ];
    }
}
