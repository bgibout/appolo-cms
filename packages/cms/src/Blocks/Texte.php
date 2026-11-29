<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;

/** Texte libre : intertitres, listes, liens, tableaux simples. */
class Texte extends Block
{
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
            TextInput::make('titre')->label('Titre de section')->maxLength(140),
            RichEditor::make('contenu')->label('Contenu')->required()
                ->toolbarButtons([['h2', 'h3', 'bold', 'italic', 'link'], ['bulletList', 'orderedList', 'blockquote', 'table'], ['undo', 'redo']]),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Conditions générales', 'contenu' => '<h2>1. Objet</h2><p>Les présentes conditions s\'appliquent à l\'abonnement notre solution.</p><ul><li>Abonnement mensuel</li><li>Campagnes illimitées</li></ul>'];
    }
}
