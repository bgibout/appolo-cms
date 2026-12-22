<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/** Texte libre : intertitres, listes, liens, tableaux simples. */
class Texte extends Block
{
    public const STYLES = ['normal' => 'Texte courant', 'encadre' => 'Encadré'];

    public const TONS = ['info' => 'Information', 'succes' => 'Réussite', 'attention' => 'Attention', 'neutre' => 'Neutre'];

    public static function name(): string
    {
        return 'texte';
    }

    public static function label(): string
    {
        return 'Texte';
    }

    public static function icon(): string
    {
        return 'heroicon-o-document-text';
    }

    public static function fields(): array
    {
        return [
            Fields::row([
                TextInput::make('titre')->label('Titre de section')->maxLength(140),
                Select::make('style')->label('Présentation')->options(self::STYLES)->default('normal')->live()->selectablePlaceholder(false),
            ]),
            Select::make('ton')->label('Ton de l\'encadré')->options(self::TONS)->default('info')->selectablePlaceholder(false)
                ->visible(fn ($get) => $get('style') === 'encadre'),
            RichEditor::make('contenu')->label('Contenu')->required(fn ($get) => blank($get('titre')))
                ->toolbarButtons([['h2', 'h3', 'bold', 'italic', 'link'], ['bulletList', 'orderedList', 'blockquote', 'table'], ['undo', 'redo']]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Conditions générales', 'contenu' => '<h2>1. Objet</h2><p>Les présentes conditions s\'appliquent à l\'abonnement notre solution.</p><ul><li>Abonnement mensuel</li><li>Campagnes illimitées</li></ul>'];
    }

    public static function variants(): array
    {
        return [['titre' => 'Ce n\'est pas de l\'intérim', 'style' => 'encadre', 'ton' => 'info', 'contenu' => '<p>Les mises à disposition durent au moins deux mois, souvent toute la saison.</p>']];
    }
}
