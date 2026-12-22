<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Configuration › Rubriques : guides, réalisations et appli présentée par le site. */
class Rubriques extends PageDeReglages
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $title = 'Rubriques';

    protected static ?string $slug = 'configuration/rubriques';

    protected static ?int $navigationSort = 3;

    protected function sections(): array
    {
        return [
            Section::make('Guides')->columns(2)->schema([
                TextInput::make('guides_nom')->label('Nom de la rubrique')->required()->maxLength(40)->helperText('Dans le fil d\'Ariane et les liens : Guides, Actualités, Blog…'),
                TextInput::make('guides_chemin')->label('Adresse de la rubrique')->required()->prefix('/')->maxLength(60)->rule('regex:/^[a-z0-9-]+$/')
                    ->helperText('« actualites » donne /actualites. Les adresses en /guides y renvoient.'),
                TextInput::make('guides_titre')->label('Titre de la rubrique')->required()->maxLength(80),
                TextInput::make('guides_auteur')->label('Auteur par défaut')->maxLength(120)->placeholder(fn () => 'L\'équipe '.Setting::siteName()),
                Textarea::make('guides_intro')->label('Présentation de la rubrique')->rows(2)->maxLength(300)->columnSpanFull(),
                TextInput::make('guides_titre_seo')->label('Titre pour les moteurs (liste des guides)')->maxLength(120)->columnSpanFull()
                    ->helperText('Vide : le titre de la rubrique. Le nom du site s\'ajoute à la fin.'),
                Textarea::make('guides_description')->label('Description pour les moteurs (liste des guides)')->rows(2)->maxLength(300)->columnSpanFull()
                    ->helperText('Vide : la présentation.'),
                Select::make('guides_mise_en_page')->label('Mise en page d\'un guide')->selectablePlaceholder(false)->default('encadre')
                    ->options(['encadre' => 'Repères dans un encadré à côté des premiers textes', 'colonne' => 'Colonne de lecture, repères sous le chapô', 'article' => 'Article : colonne de lecture avec sommaire à côté, visuels dans le fil du texte']),
                Repeater::make('guides_categories')->label('Catégories')->columns(2)->columnSpanFull()->minItems(1)->addActionLabel('Ajouter une catégorie')->schema([
                    TextInput::make('cle')->label('Clé')->required()->maxLength(30)->rule('regex:/^[a-z0-9-]+$/')->helperText('Dans l\'adresse : /guides?categorie=…'),
                    TextInput::make('libelle')->label('Libellé')->required()->maxLength(60),
                ]),
                Group::make()->statePath('guides_appel')->columnSpanFull()->schema([
                    TextInput::make('titre')->label('Appel à l\'action sous les guides : titre')->maxLength(140)->helperText('Vide : pas d\'appel à l\'action.'),
                    Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300),
                    Fields::buttons(),
                ]),
                Group::make()->statePath('guides_appel_liste')->columnSpanFull()->schema([
                    TextInput::make('titre')->label('Appel à l\'action sous la liste des guides : titre')->maxLength(140)->helperText('Vide : le même que sous les guides.'),
                    Textarea::make('texte')->label('Texte')->rows(2)->maxLength(300),
                    Fields::buttons(),
                ]),
            ]),
            Section::make('Réalisations')->columns(2)
                ->description(fn () => 'Portfolio du site : liste /realisations et fiches projet. '.(Realisation::active() ? 'Module activé.' : 'Module désactivé : à activer dans Configuration › Modules.'))->schema([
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
            Section::make('Boutique')->columns(2)
                ->description(fn () => 'Rubrique /boutique : catégories et fiches produits. '.(Produit::active() ? 'Module activé.' : 'Module désactivé : à activer dans Configuration › Modules.'))->schema([
                    TextInput::make('boutique_titre')->label('Titre de la rubrique')->required()->maxLength(80),
                    Textarea::make('boutique_intro')->label('Présentation de la rubrique')->rows(2)->maxLength(300),
                    TextInput::make('boutique_surtitre')->label('Surtitre de la rubrique')->maxLength(60)->placeholder('La boutique'),
                    TextInput::make('boutique_tuiles_titre')->label('Titre au-dessus des catégories')->maxLength(100)->placeholder('De quoi avez-vous besoin ?'),
                    Fields::media('boutique_visuel_media', 'Photo de la rubrique (à droite du titre)'),
                    Fields::media('boutique_visuel_2_media', 'Seconde photo, posée en biais (facultatif)'),
                    Textarea::make('boutique_atouts')->label('Atouts de la boutique')->rows(3)->maxLength(400)->columnSpanFull()
                        ->helperText('Une ligne par atout (paiement, livraison, facture…) : sous la présentation de la boutique et sous le bouton d\'achat des fiches. Vide : rien.'),
                    TextInput::make('espace_pro_accroche')->label('Titre de la page « Espace pro »')->maxLength(120)->columnSpanFull()
                        ->helperText('Page de connexion de l\'espace pro, pour qui n\'a pas encore de compte. Vide : « Espace pro ».'),
                    Textarea::make('espace_pro_avantages')->label('Avantages du compte pro')->rows(4)->maxLength(800)->columnSpanFull()
                        ->helperText('Une ligne par avantage, « Titre : explication ». Montrés en cartes sur la page de connexion de l\'espace pro, avec les produits des catégories réservées aux pros. Vide : rien.'),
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
        ];
    }
}
