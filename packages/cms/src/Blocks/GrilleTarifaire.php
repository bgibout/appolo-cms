<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

/** Offres : nom, prix, unité, mention HT, liste, bouton, mise en avant. */
class GrilleTarifaire extends Block
{
    public static function name(): string
    {
        return 'grille_tarifaire';
    }

    public static function label(): string
    {
        return 'Grille tarifaire';
    }

    public static function icon(): string
    {
        return 'heroicon-o-currency-euro';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->maxLength(140)]),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(300),
            self::offres('offres', 'Offres')->minItems(1),
            Section::make('Deux tarifs au choix (annuel ou mensuel, par exemple)')->compact()->collapsed()->schema([
                Fields::row([TextInput::make('onglet_1')->label('Nom de la première série')->maxLength(40)->placeholder('Paiement annuel'), TextInput::make('onglet_2')->label('Nom de la seconde série')->maxLength(40)->placeholder('Mensuel')]),
                self::offres('offres_2', 'Offres de la seconde série')->defaultItems(0)->helperText('Avec les deux noms et au moins une offre ici, le visiteur passe d\'une série à l\'autre par une bascule.'),
            ]),
            RichEditor::make('note')->label('Note sous la grille')->toolbarButtons([['bold', 'italic', 'link']]),
        ];
    }

    private static function offres(string $nom, string $libelle): Repeater
    {
        return Repeater::make($nom)->label($libelle)->maxItems(4)->addActionLabel('Ajouter une offre')
            ->itemLabel(fn (array $state) => $state['nom'] ?? null)->collapsible()
            ->schema([
                Fields::row([TextInput::make('nom')->label('Nom')->required()->maxLength(60), TextInput::make('prix')->label('Prix')->maxLength(20)->placeholder('29 €')->helperText('Vide : « Sur devis », ou la mention ci-dessous.'), TextInput::make('unite')->label('Unité')->maxLength(40)->placeholder('/ mois / écran')], 3),
                Fields::row([Toggle::make('ht')->label('Mention HT')->default(true), Toggle::make('mise_en_avant')->label('Mettre en avant'), Fields::icon()]),
                Fields::row([TextInput::make('accroche')->label('Accroche')->maxLength(80), TextInput::make('mention_prix')->label('Mention à la place du prix')->maxLength(120)->placeholder('Disponible en paiement annuel seulement')]),
                Repeater::make('liste')->label('Ce qui est compris')->simple(TextInput::make('texte')->required()->maxLength(120))->defaultItems(0),
                Fields::row([TextInput::make('bouton_libelle')->label('Texte du bouton')->maxLength(40), Fields::link('bouton_lien', 'Lien du bouton')]),
            ]);
    }

    public static function sample(): array
    {
        return ['titre' => 'Un prix unique, sans surprise.', 'intro' => null, 'offres' => [['nom' => 'Abonnement notre solution', 'prix' => '29 €', 'unite' => '/ mois / écran', 'ht' => true, 'mise_en_avant' => true, 'liste' => ['Éditeur et widgets', 'Médiathèque, 500 Mo par écran'], 'bouton_libelle' => 'Demander une démo', 'bouton_lien' => '/demo'], ['nom' => 'Player IrisPlay', 'prix' => '129 €', 'unite' => 'l\'unité', 'ht' => true, 'mise_en_avant' => false, 'liste' => ['Boîtier HDMI préconfiguré', 'Garantie 2 ans'], 'bouton_libelle' => 'Demander un devis', 'bouton_lien' => '/devis']]];
    }

    public static function variants(): array
    {
        return [['surtitre' => 'Abonnement', 'titre' => 'Selon le nombre de ressources suivies', 'note' => '<p>Prix hors taxes. <strong>Sans engagement</strong>.</p>', 'offres' => [
            ['nom' => 'Jusqu\'à 50 ressources', 'prix' => '49 €', 'unite' => '/ mois', 'ht' => true, 'accroche' => 'Pour démarrer.', 'liste' => ['Rappels par e-mail']],
            ['nom' => 'Jusqu\'à 500 ressources', 'prix' => '149 €', 'unite' => '/ mois', 'ht' => true, 'accroche' => 'Le plus choisi.', 'mise_en_avant' => true, 'liste' => ['Rappels', 'Tableau de bord par site'], 'bouton_libelle' => 'Demander une démo', 'bouton_lien' => '/demo'],
            ['nom' => 'Plus de 5 000 ressources', 'prix' => null, 'accroche' => 'Pour les groupes.', 'liste' => [], 'bouton_libelle' => 'Demander un devis', 'bouton_lien' => '/devis'],
        ]], ['titre' => 'Deux tarifs au choix', 'onglet_1' => 'Paiement annuel', 'onglet_2' => 'Mensuel', 'offres' => [
            ['nom' => 'Niveau 1', 'icone' => 'graine', 'prix' => '96 €', 'unite' => 'TTC / an', 'ht' => false, 'liste' => ['Badge de partenaire'], 'bouton_libelle' => 'Choisir', 'bouton_lien' => '/offre-1'],
            ['nom' => 'Niveau 2', 'icone' => 'plante', 'prix' => '360 €', 'unite' => 'TTC / an', 'ht' => false, 'mise_en_avant' => true, 'liste' => ['Kit de communication'], 'bouton_libelle' => 'Choisir', 'bouton_lien' => '/offre-2'],
        ], 'offres_2' => [
            ['nom' => 'Niveau 1', 'icone' => 'graine', 'mention_prix' => 'Disponible en paiement annuel seulement', 'liste' => ['Badge de partenaire']],
            ['nom' => 'Niveau 2', 'icone' => 'plante', 'prix' => '30 €', 'unite' => 'TTC / mois', 'ht' => false, 'mise_en_avant' => true, 'liste' => ['Kit de communication'], 'bouton_libelle' => 'Choisir', 'bouton_lien' => '/offre-3'],
        ]]];
    }
}
