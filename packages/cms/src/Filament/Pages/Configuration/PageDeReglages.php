<?php

namespace Appolo\Cms\Filament\Pages\Configuration;

use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Integrations;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

/**
 * Page de configuration d'un thème (identité, apparence, rubriques…) : une partie des réglages du site, son propre
 * bouton Enregistrer. Réservée aux administrateurs. Les secrets (champSecret) ne sont jamais renvoyés au navigateur.
 */
abstract class PageDeReglages extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Configuration';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @return array<int, mixed> sections du formulaire */
    abstract protected function sections(): array;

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
        return $schema->statePath('data')->components($this->sections());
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
        $etat = $this->form->getState();
        $secrets = (array) Arr::pull($etat, 'secrets', []);
        $effacer = (array) Arr::pull($etat, 'secrets_effacer', []);
        // La liste des blocs est enregistrée telle quelle : un bloc d'une version suivante arrive décoché.
        Setting::put($etat);
        foreach (Integrations::SECRETS as $cle) {
            if (filled($secrets[$cle] ?? null)) {
                Integrations::enregistrerSecret($cle, $secrets[$cle]);
            } elseif ($effacer[$cle] ?? false) {
                Integrations::enregistrerSecret($cle, null);
            }
        }
        $this->data['secrets'] = [];
        $this->data['secrets_effacer'] = [];
        Notification::make()->success()->title('Réglages enregistrés')->send();
    }

    /** Champ d'un secret : jamais réaffiché ; vide, la valeur enregistrée est gardée ; une case l'efface. */
    protected static function champSecret(string $cle, string $label, ?string $aide = null): array
    {
        return [
            TextInput::make("secrets.$cle")->label($label)->password()->autocomplete('new-password')->maxLength(500)
                ->placeholder(fn () => Integrations::aSecret($cle) ? 'Enregistrée : laisser vide pour la garder' : 'Aucune valeur enregistrée')
                ->helperText($aide),
            Toggle::make("secrets_effacer.$cle")->label('Effacer la valeur enregistrée')->visible(fn () => Integrations::aSecret($cle)),
        ];
    }
}
