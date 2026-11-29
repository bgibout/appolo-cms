<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use Appolo\Cms\Support\Integrations;
use BackedEnum;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Configuration › Formulaires et liaisons : APPOLO Gestion et destinataires des demandes par e-mail. */
class Liaisons extends PageDeReglages
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $title = 'Formulaires et liaisons';

    protected static ?string $slug = 'configuration/liaisons';

    protected static ?int $navigationSort = 7;

    protected function sections(): array
    {
        return [
            Section::make('APPOLO Gestion')->columns(2)
                ->description('Chaque demande du site (contact, devis, démo, diagnostic) y devient une opportunité « Piste ». Adresse et secret : Gestion › Réglages › Prospects. Sans eux, les demandes partent seulement par e-mail.')
                ->schema([
                    TextInput::make('gestion_url')->label('Adresse de réception')->url()->maxLength(255)->columnSpanFull()
                        ->placeholder('https://gestion.portail.pro/prospects/appolo'),
                    ...self::champSecret('gestion_secret', 'Secret partagé', 'Sert à signer les envois.'),
                    TextInput::make('gestion_source')->label('Source affichée dans Gestion')->maxLength(80)
                        ->placeholder(fn () => (string) parse_url((string) config('app.url'), PHP_URL_HOST))
                        ->helperText('Vide : le domaine du site.'),
                ]),
            Section::make('E-mails des demandes')->schema([
                TextInput::make('demandes_destinataires')->label('Destinataires')->maxLength(500)
                    ->placeholder(fn () => implode(', ', Integrations::destinataires()))
                    ->helperText('Adresses séparées par des virgules : chaque demande leur est envoyée, que Gestion la reçoive ou non. Vide : l\'e-mail des coordonnées.')
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) {
                        foreach (array_filter(array_map('trim', explode(',', (string) $value)), 'filled') as $adresse) {
                            if (! filter_var($adresse, FILTER_VALIDATE_EMAIL)) {
                                $fail("« $adresse » n'est pas une adresse e-mail.");
                            }
                        }
                    }),
            ]),
        ];
    }
}
