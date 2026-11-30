<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Integrations;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/** Configuration › Formulaires et liaisons : APPOLO Gestion, application reliée et destinataires des demandes par e-mail. */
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
            Section::make('Application reliée')->columns(2)
                ->description('Facultatif : chaque demande part aussi, en JSON signé, vers une adresse de l\'application que présente le site (ex. le suivi des prospects de portail.pro). Même signature que pour Gestion ; l\'appli répond 2xx quand elle a pris la demande. Notice pour l\'appli : docs/formulaires-appli.md du dépôt du CMS.')
                ->schema([
                    TextInput::make('appli_url')->label('Adresse de réception')->url()->maxLength(255)->columnSpanFull()
                        ->rule('starts_with:https://')->validationMessages(['starts_with' => 'Une adresse en https:// : la demande contient des données personnelles.'])
                        ->placeholder('https://app.exemple.fr/integrations/demandes'),
                    ...self::champSecret('appli_secret', 'Secret partagé', 'Le même que dans l\'application.'),
                    TextInput::make('appli_nom')->label('Nom affiché')->maxLength(60)->placeholder('Application reliée')
                        ->helperText('Repris dans la liste des demandes (ex. « Portail »).'),
                ]),
            Section::make('Case de consentement')->schema([
                Textarea::make('formulaires_consentement')->label('Phrase de la case')->rows(2)->maxLength(300)
                    ->placeholder(fn () => 'J\'accepte que '.Setting::get('raison_sociale').' utilise ces informations pour me recontacter (voir la page Confidentialité).')
                    ->helperText('Le mot « Confidentialité » devient le lien vers la page de confidentialité. Vide : la phrase du CMS.'),
            ]),
            Section::make('E-mails des demandes')->schema([
                TextInput::make('demandes_destinataires')->label('Destinataires')->maxLength(500)
                    ->placeholder(fn () => implode(', ', Integrations::destinataires()))
                    ->helperText('Adresses séparées par des virgules : copie de secours, envoyée quand ni Gestion ni l\'application reliée n\'ont pris la demande (ou quand aucune n\'est réglée). Vide : l\'e-mail des coordonnées.')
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
