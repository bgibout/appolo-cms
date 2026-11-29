<?php

namespace Appolo\Cms\Filament\Pages;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Theme;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Réglages du site : identité, coordonnées, réseaux sociaux, mesure d'audience, liens vers l'appli, médiathèque. Réservé aux administrateurs. */
class Reglages extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $title = 'Réglages du site';

    protected static ?string $navigationLabel = 'Réglages';

    protected static ?string $slug = 'reglages';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->form->fill(Setting::values());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Identité du site')->columns(2)->description('Nom affiché dans l\'onglet, les partages, les e-mails et l\'admin ; logos de l\'en-tête et du pied de page.')->schema([
                TextInput::make('nom_site')->label('Nom du site')->required()->maxLength(80),
                TextInput::make('accroche')->label('Accroche du pied de page')->maxLength(160),
                Fields::media('logo_media', 'Logo (fond clair)'),
                Fields::media('logo_negatif_media', 'Logo négatif (fond sombre)'),
                Fields::media('icone_media', 'Icône d\'onglet (carrée, 192 px au moins)'),
            ]),
            Section::make('Coordonnées')->columns(2)->description('Reprises par le bloc « Coordonnées » et le pied de page.')->schema([
                TextInput::make('raison_sociale')->label('Raison sociale')->required()->maxLength(120),
                TextInput::make('adresse')->label('Adresse')->required()->maxLength(255),
                TextInput::make('telephone')->label('Téléphone')->tel()->maxLength(30),
                TextInput::make('email')->label('E-mail')->email()->maxLength(190),
                TextInput::make('carte_url')->label('Lien vers la carte')->url()->maxLength(500)->columnSpanFull(),
                TextInput::make('annee_creation')->label('Année de création')->numeric()->minValue(1900)->maxValue(2100),
                TextInput::make('zones_desservies')->label('Zones desservies')->maxLength(500)->placeholder('Pau, Béarn, Pyrénées-Atlantiques, Nouvelle-Aquitaine')
                    ->helperText('Séparées par des virgules. Pour Google (données structurées de l\'entreprise).'),
            ]),
            Section::make('Réseaux sociaux')->columns(2)->schema([
                TextInput::make('linkedin')->label('LinkedIn')->url()->maxLength(255),
                TextInput::make('facebook')->label('Facebook')->url()->maxLength(255),
                TextInput::make('instagram')->label('Instagram')->url()->maxLength(255),
                TextInput::make('youtube')->label('YouTube')->url()->maxLength(255),
                TextInput::make('google_business')->label('Fiche Google Business')->url()->maxLength(255),
            ]),
            Section::make('Appli présentée')->columns(3)->description('Facultatif : l\'appli que le site présente (lien de connexion des menus, données structurées).')->schema([
                TextInput::make('app_nom')->label('Nom de l\'appli')->maxLength(80),
                TextInput::make('app_url')->label('Adresse de l\'appli')->url()->maxLength(255),
                TextInput::make('connexion_url')->label('Page de connexion')->url()->maxLength(255),
                Textarea::make('logiciel_description')->label('Description du logiciel pour Google')->rows(2)->maxLength(300)->columnSpanFull()
                    ->helperText('Vide : pas de données structurées « logiciel ».'),
                TextInput::make('offre_prix')->label('Prix de départ (€ HT par mois)')->maxLength(10),
                TextInput::make('offre_description')->label('Précision sur le prix')->maxLength(200)->columnSpan(2),
            ]),
            Section::make('Guides')->columns(2)->collapsed()->schema([
                TextInput::make('guides_titre')->label('Titre de la rubrique')->required()->maxLength(80),
                TextInput::make('guides_auteur')->label('Auteur par défaut')->maxLength(120)->placeholder(fn () => 'L\'équipe '.Setting::siteName()),
                Textarea::make('guides_intro')->label('Présentation de la rubrique')->rows(2)->maxLength(300)->columnSpanFull(),
                Repeater::make('guides_categories')->label('Catégories')->columns(2)->columnSpanFull()->minItems(1)->addActionLabel('Ajouter une catégorie')->schema([
                    TextInput::make('cle')->label('Clé')->required()->maxLength(30)->rule('regex:/^[a-z0-9-]+$/')->helperText('Dans l\'adresse : /guides?categorie=…'),
                    TextInput::make('libelle')->label('Libellé')->required()->maxLength(60),
                ]),
                Group::make()->statePath('guides_appel')->columnSpanFull()->schema([
                    TextInput::make('titre')->label('Appel à l\'action sous les guides : titre')->maxLength(140)->helperText('Vide : pas d\'appel à l\'action.'),
                    Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300),
                    Fields::buttons(),
                ]),
            ]),
            Section::make('Réalisations')->columns(2)->collapsed()
                ->description('Portfolio du site : liste /realisations et fiches projet. Désactivée, la rubrique n\'apparaît ni sur le site ni dans l\'admin.')->schema([
                    Toggle::make('realisations_actives')->label('Rubrique Réalisations activée')->columnSpanFull(),
                    TextInput::make('realisations_titre')->label('Titre de la rubrique')->required()->maxLength(80),
                    Textarea::make('realisations_intro')->label('Présentation de la rubrique')->rows(2)->maxLength(300),
                    Repeater::make('realisations_services')->label('Services (filtres de la liste)')->columns(2)->columnSpanFull()->defaultItems(0)->addActionLabel('Ajouter un service')->schema([
                        TextInput::make('cle')->label('Clé')->required()->maxLength(30)->rule('regex:/^[a-z0-9-]+$/')->helperText('Dans l\'adresse : /realisations?service=…'),
                        TextInput::make('libelle')->label('Libellé')->required()->maxLength(60),
                    ]),
                    Group::make()->statePath('realisations_appel')->columnSpanFull()->schema([
                        TextInput::make('titre')->label('Appel à l\'action sous les réalisations : titre')->maxLength(140)->helperText('Vide : pas d\'appel à l\'action.'),
                        Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300),
                        Fields::buttons(),
                    ]),
                ]),
            Section::make('Thème')->statePath('theme')->collapsed()->columns(3)
                ->description('Couleurs, polices et arrondis du site. Une couleur laissée vide reprend celle du préréglage.')->schema([
                    Select::make('preset')->label('Préréglage')->options(Theme::presetOptions())->default('appolo')->selectablePlaceholder(false)->live(),
                    Select::make('mode')->label('Affichage')->options(Theme::MODES)->default('auto')->selectablePlaceholder(false),
                    Select::make('rayon')->label('Arrondi des cartes')->options(Theme::RAYONS)->placeholder('Celui du préréglage'),
                    Select::make('police_titres')->label('Police des titres')->options(fn (Get $get) => Theme::fontOptions(['polices' => (array) $get('polices')]))->placeholder('Celle du préréglage'),
                    Select::make('police_texte')->label('Police du texte')->options(fn (Get $get) => Theme::fontOptions(['polices' => (array) $get('polices')]))->placeholder('Celle du préréglage'),
                    Select::make('police_etiquettes')->label('Police des surtitres')->options(fn (Get $get) => Theme::fontOptions(['polices' => (array) $get('polices')]))->placeholder('Celle du préréglage'),
                    Select::make('boutons')->label('Forme des boutons')->options(Theme::BOUTONS)->placeholder('Celle du préréglage'),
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
            Section::make('Blocs proposés')->collapsed()
                ->description('Les blocs que les rédacteurs peuvent ajouter. Un bloc décoché reste affiché dans les pages qui l\'emploient déjà.')->schema([
                    CheckboxList::make('blocs')->hiddenLabel()->columns(3)->bulkToggleable()
                        ->options(fn () => collect(Catalogue::BLOCKS)->mapWithKeys(fn (string $b) => [$b::name() => $b::label()])->all())
                        ->afterStateHydrated(fn (CheckboxList $component, $state) => $component->state($state ?? array_map(fn (string $b) => $b::name(), Catalogue::BLOCKS))),
                ]),
            Section::make('Référencement et mesure')->columns(2)->schema([
                Fields::media('image_partage_media', 'Image de partage par défaut (1200 × 630)'),
                TextInput::make('media_max_mo')->label('Poids maximal d\'un fichier (Mo)')->numeric()->minValue(1)->maxValue(60)->required(),
                Textarea::make('mesure_audience')->label('Balise de mesure d\'audience')->rows(4)->columnSpanFull()
                    ->helperText('Collée telle quelle dans l\'en-tête des pages, en production seulement. Outil sans cookie conseillé (pas de bandeau à afficher).'),
            ]),
        ]);
    }

    /** Sélecteurs de couleur d'un mode, avec la valeur du préréglage en indication. */
    private static function colorFields(string $mode): array
    {
        return collect(Theme::COULEURS)->map(fn (string $label, string $token) => ColorPicker::make($token)->label($label)
            ->rule('regex:/^#[0-9a-fA-F]{6}$/')
            ->placeholder(fn (Get $get) => Theme::PRESETS[$get('../preset') ?? 'appolo'][$mode][$token] ?? null))->values()->all();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Enregistrer')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        // La liste des blocs est enregistrée telle quelle : un bloc d'une version suivante arrive décoché.
        Setting::put($this->form->getState());
        Notification::make()->success()->title('Réglages enregistrés')->send();
    }
}
