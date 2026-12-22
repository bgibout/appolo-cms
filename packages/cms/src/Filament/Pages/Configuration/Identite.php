<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use Appolo\Cms\Blocks\Fields;
use Appolo\Cms\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Configuration › Identité et coordonnées : nom, logos, coordonnées, réseaux sociaux. */
class Identite extends PageDeReglages
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $title = 'Identité et coordonnées';

    protected static ?string $navigationLabel = 'Identité et coordonnées';

    protected static ?string $slug = 'configuration/identite';

    protected static ?int $navigationSort = 1;

    protected function sections(): array
    {
        return [
            Section::make('Identité du site')->columns(2)->description('Nom affiché dans l\'onglet, les partages, les e-mails et l\'admin ; logos de l\'en-tête et du pied de page.')->schema([
                TextInput::make('nom_site')->label('Nom du site')->required()->maxLength(80),
                TextInput::make('accroche')->label('Accroche du pied de page')->maxLength(160),
                TextInput::make('mention_editeur')->label('Mention de l\'éditeur (pied de page)')->maxLength(160)
                    ->placeholder(fn () => 'Édité par '.Setting::get('raison_sociale').'.'),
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
            Section::make('Avertissement à l\'arrivée')->description('Fenêtre montrée une fois par visite, sur la première page ouverte. Vide : rien ne s\'affiche.')->schema([
                RichEditor::make('avertissement_texte')->label('Texte')->toolbarButtons([['bold', 'italic', 'link']]),
                TextInput::make('avertissement_bouton')->label('Texte du bouton')->maxLength(40),
            ]),
            Section::make('Réseaux sociaux')->columns(2)->schema([
                TextInput::make('linkedin')->label('LinkedIn')->url()->maxLength(255),
                TextInput::make('facebook')->label('Facebook')->url()->maxLength(255),
                TextInput::make('instagram')->label('Instagram')->url()->maxLength(255),
                TextInput::make('youtube')->label('YouTube')->url()->maxLength(255),
                TextInput::make('google_business')->label('Fiche Google Business')->url()->maxLength(255),
            ]),
        ];
    }
}
