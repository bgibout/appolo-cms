<?php

namespace Appolo\Cms\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/** Questions et réponses, avec le balisage FAQPage pour Google. */
class Faq extends Block
{
    public static function name(): string
    {
        return 'faq';
    }

    public static function label(): string
    {
        return 'FAQ';
    }

    public static function icon(): string
    {
        return 'heroicon-o-question-mark-circle';
    }

    public static function fields(): array
    {
        return [
            Fields::row([TextInput::make('surtitre')->label('Surtitre')->maxLength(80), TextInput::make('titre')->label('Titre de section')->default('Questions fréquentes')->maxLength(140)]),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            self::questions()->minItems(1),
        ];
    }

    public static function sample(): array
    {
        return ['titre' => 'Questions fréquentes', 'questions' => [['question' => 'Que se passe-t-il si Internet coupe ?', 'reponse' => 'L\'écran continue de diffuser le diaporama en cours et se met à jour dès que le réseau revient.'], ['question' => 'Y a-t-il un engagement ?', 'reponse' => 'Non, l\'abonnement est mensuel et sans engagement.']]];
    }

    /** Liste de questions, reprise par le bloc « Colonnes ». */
    public static function questions(): Repeater
    {
        return Repeater::make('questions')->label('Questions')->defaultItems(0)->addActionLabel('Ajouter une question')->collapsible()->reorderable()
            ->itemLabel(fn (array $state) => $state['question'] ?? null)
            ->schema([TextInput::make('question')->label('Question')->required()->maxLength(200), Textarea::make('reponse')->label('Réponse')->required()->rows(3)->maxLength(1500)]);
    }
}
