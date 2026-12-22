<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Page;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Formulaire de demande de démo, de devis ou de prise de contact, envoyé vers APPOLO Gestion (DemandeController).
 * Champs fixes : prénom, nom, e-mail, téléphone, structure, fonction, message, consentement. Le reste de la
 * structure se règle dans le bloc : textes, étapes affichées à côté, intitulé de la structure, téléphone
 * obligatoire ou non, et champs complémentaires (texte, liste, nombre, mois, date, zone de texte), enregistrés
 * dans `demandes.details` sous leur libellé.
 */
class Formulaire extends Block
{
    public const DISPOSITIONS = ['cote' => 'Texte à gauche, formulaire à droite', 'pleine' => 'Titre au-dessus, formulaire pleine largeur'];

    public const TYPES_CHAMP = ['texte' => 'Texte court', 'zone' => 'Texte long', 'liste' => 'Liste de choix', 'cases' => 'Cases à cocher (plusieurs choix)', 'nombre' => 'Nombre', 'mois' => 'Mois', 'date' => 'Date', 'case' => 'Case à cocher'];

    public static function name(): string
    {
        return 'formulaire';
    }

    public static function label(): string
    {
        return 'Formulaire';
    }

    public static function icon(): string
    {
        return 'heroicon-o-envelope';
    }

    public static function fields(): array
    {
        return [
            Fields::row([Select::make('type')->label('Formulaire')->options(Demande::FORMULAIRES)->required()->default('demo')->live()
                ->afterStateUpdated(function (?string $state, $set) {
                    // Prise de contact : téléphone et structure deviennent facultatifs (modifiables ensuite).
                    $set('telephone_obligatoire', $state === 'demo');
                    $set('societe_obligatoire', $state !== 'contact');
                })->selectablePlaceholder(false), Select::make('page_merci')->label('Page de remerciement')->options(fn () => Page::query()->orderBy('path')->pluck('path', 'id')->all())->searchable()]),
            Fields::row([
                TextInput::make('titre')->label('Titre')->maxLength(140),
                Select::make('disposition')->label('Disposition')->options(self::DISPOSITIONS)->default('cote')->selectablePlaceholder(false),
            ]),
            Textarea::make('texte')->label('Texte d\'accompagnement')->rows(2)->maxLength(400),
            RichEditor::make('encart')->label('Encart à côté du formulaire (adresse, e-mails…)')->toolbarButtons([['h3', 'bold', 'italic', 'link'], ['bulletList']]),
            Fields::buttons(1),
            Fields::row([
                TextInput::make('etapes_titre')->label('Titre au-dessus des étapes')->maxLength(80)->placeholder('Pendant la démo'),
                TextInput::make('texte_merci')->label('Message après l\'envoi')->maxLength(200)->placeholder('Nous vous rappelons sous un jour ouvré.'),
            ]),
            Repeater::make('etapes')->label('Étapes affichées à côté du formulaire')->simple(TextInput::make('texte')->required()->maxLength(160))
                ->defaultItems(0)->maxItems(4)->addActionLabel('Ajouter une étape'),
            Fields::row([
                TextInput::make('lien_libelle')->label('Lien sous les étapes')->maxLength(60)->placeholder('Plutôt un devis ?'),
                TextInput::make('lien_url')->label('Adresse du lien')->maxLength(255)->placeholder('/devis')->requiredWith('lien_libelle'),
            ]),
            Section::make('Structure du formulaire')->compact()->collapsed()->schema([
                Fields::row([
                    TextInput::make('libelle_societe')->label('Intitulé du champ « Structure »')->maxLength(60)->placeholder('Structure'),
                    TextInput::make('exemple_societe')->label('Exemple dans le champ')->maxLength(80)->placeholder('Commerce, mairie, association…'),
                ]),
                Fields::row([
                    Toggle::make('telephone_obligatoire')->label('Téléphone obligatoire')->default(true),
                    Toggle::make('societe_obligatoire')->label('Structure obligatoire')->default(true),
                    TextInput::make('libelle_message')->label('Intitulé du message')->maxLength(60)->placeholder('Votre projet (facultatif)'),
                ], 3),
                TextInput::make('exemple_message')->label('Exemple dans le message')->maxLength(160)->placeholder('Par exemple : …'),
                Fields::row([
                    Toggle::make('message_replie')->label('Message replié dans « Ajouter une précision »')->helperText('Sauf pour une prise de contact.'),
                    Toggle::make('sans_mention_facultatif')->label('Ne pas écrire « (facultatif) » après les champs complémentaires'),
                ]),
                Fields::row([
                    Toggle::make('sans_telephone')->label('Ne pas demander le téléphone'),
                    Toggle::make('sans_societe')->label('Ne pas demander la structure'),
                    Toggle::make('sans_fonction')->label('Ne pas proposer la fonction'),
                ], 3),
                Repeater::make('champs')->label('Champs complémentaires')->defaultItems(0)->maxItems(8)->reorderable()->collapsible()
                    ->itemLabel(fn (array $state) => filled($state['libelle'] ?? null) ? $state['libelle'] : null)
                    ->addActionLabel('Ajouter un champ')
                    ->schema([
                        Fields::row([
                            TextInput::make('libelle')->label('Libellé')->required()->maxLength(80),
                            Select::make('type')->label('Type')->options(self::TYPES_CHAMP)->default('texte')->required()->live()->selectablePlaceholder(false),
                            Toggle::make('obligatoire')->label('Obligatoire')->inline(false),
                        ], 3),
                        TagsInput::make('choix')->label('Choix proposés')->placeholder('Ajouter un choix')->visible(fn ($get) => in_array($get('type'), ['liste', 'cases'], true))->required(fn ($get) => in_array($get('type'), ['liste', 'cases'], true)),
                        TextInput::make('defaut')->label(fn ($get) => $get('type') === 'liste' ? 'Choix présélectionné' : 'Valeur proposée')->maxLength(80)
                            ->visible(fn ($get) => in_array($get('type'), ['liste', 'nombre'], true))
                            ->helperText(fn ($get) => $get('type') === 'liste' ? 'Un des choix ci-dessus, écrit à l\'identique. Vide : « Choisir… ».' : 'Un nombre déjà inscrit dans le champ, que le visiteur peut changer.'),
                        Fields::row([
                            TextInput::make('aide')->label('Aide sous le champ')->maxLength(160),
                            Toggle::make('pleine_largeur')->label('Pleine largeur')->inline(false),
                        ]),
                    ]),
            ]),
        ];
    }

    public static function references(): array
    {
        return ['page_merci' => 'page'];
    }

    public static function sample(): array
    {
        return ['type' => 'demo', 'page_merci' => null, 'titre' => 'Demander une démo', 'texte' => '30 minutes en visio, avec des exemples de votre secteur.',
            'etapes_titre' => 'Pendant la démo', 'etapes' => ['Nous partons de votre besoin.', 'Nous vous montrons l\'outil en situation.', 'Nous répondons à vos questions.'],
            'telephone_obligatoire' => true, 'champs' => [['libelle' => 'Secteur', 'type' => 'liste', 'obligatoire' => false, 'choix' => ['Commerce', 'Collectivité', 'Autre']]]];
    }

    public static function variants(): array
    {
        return [['type' => 'contact', 'titre' => 'Nous écrire', 'texte' => 'Une question, un projet ? Nous répondons sous un jour ouvré.',
            'telephone_obligatoire' => false, 'societe_obligatoire' => false, 'libelle_message' => 'Votre message'],
            ['type' => 'contact', 'titre' => 'Formulaire court, avec un encart', 'sans_telephone' => true, 'sans_societe' => true, 'sans_fonction' => true,
                'encart' => '<h3>Siège social</h3><p>1 rue de l\'Exemple<br>64000 Pau</p>', 'boutons' => [['libelle' => 'Nous rejoindre', 'lien' => '/adhesion', 'style' => 'principal']]],
            ['type' => 'devis', 'disposition' => 'pleine', 'titre' => 'Formulaire en pleine largeur', 'texte' => 'Le titre et le texte au-dessus, les champs sur trois colonnes.',
                'champs' => [['libelle' => 'Type d\'établissement', 'type' => 'liste', 'obligatoire' => true, 'choix' => ['Bar', 'Discothèque']], ['libelle' => 'Code postal', 'type' => 'texte']]]];
    }

    /**
     * Champs complémentaires valides du bloc, avec un nom de champ stable dérivé du libellé (« extra_secteur »).
     *
     * @return list<array{nom: string, libelle: string, type: string, obligatoire: bool, choix: list<string>, aide: ?string, pleine_largeur: bool, defaut: ?string}>
     */
    public static function extraFields(array $data): array
    {
        $fields = [];
        foreach ((array) ($data['champs'] ?? []) as $champ) {
            $libelle = trim((string) ($champ['libelle'] ?? ''));
            $type = array_key_exists($champ['type'] ?? '', self::TYPES_CHAMP) ? $champ['type'] : 'texte';
            if ($libelle === '') {
                continue;
            }
            $nom = 'extra_'.Str::slug($libelle, '_');
            if (collect($fields)->contains('nom', $nom)) {
                $nom .= '_'.(count($fields) + 1);
            }
            $fields[] = [
                'nom' => $nom,
                'libelle' => $libelle,
                'type' => $type,
                'obligatoire' => (bool) ($champ['obligatoire'] ?? false),
                'choix' => array_values(array_filter(array_map('strval', (array) ($champ['choix'] ?? [])), 'filled')),
                'aide' => $champ['aide'] ?? null,
                'pleine_largeur' => (bool) ($champ['pleine_largeur'] ?? false) || in_array($type, ['zone', 'cases'], true),
                'defaut' => match (true) {
                    $type === 'liste' && in_array((string) ($champ['defaut'] ?? ''), (array) ($champ['choix'] ?? []), true) => (string) $champ['defaut'],
                    $type === 'nombre' && is_numeric($champ['defaut'] ?? null) && $champ['defaut'] >= 0 => (string) $champ['defaut'],
                    default => null,
                },
            ];
        }

        return $fields;
    }

    /** @return array<string, list<mixed>> Règles de validation des champs complémentaires. */
    public static function extraRules(array $data): array
    {
        $rules = [];
        foreach (self::extraFields($data) as $f) {
            if ($f['type'] === 'cases') {
                $rules[$f['nom']] = [$f['obligatoire'] ? 'required' : 'nullable', 'array'];
                $rules[$f['nom'].'.*'] = [Rule::in($f['choix'])];

                continue;
            }
            $rules[$f['nom']] = [$f['obligatoire'] ? 'required' : 'nullable', ...match ($f['type']) {
                'zone' => ['string', 'max:5000'],
                'liste' => [Rule::in($f['choix'])],
                'nombre' => ['numeric', 'min:0', 'max:1000000'],
                'mois' => ['date_format:Y-m'],
                'date' => ['date_format:Y-m-d'],
                'case' => $f['obligatoire'] ? ['accepted'] : ['boolean'],
                default => ['string', 'max:255'],
            }];
        }

        return $rules;
    }

    /**
     * Valeurs saisies, rangées sous leur libellé (« Secteur » => « Commerce »), pour la demande.
     *
     * @return array<string, string> plusieurs cases cochées : leurs libellés séparés par des virgules
     */
    public static function extraValues(array $data, array $input): array
    {
        $values = [];
        foreach (self::extraFields($data) as $f) {
            $value = $input[$f['nom']] ?? null;
            if ($f['type'] === 'cases') {
                $value = implode(', ', array_values(array_intersect($f['choix'], (array) $value)));
            } elseif ($f['type'] === 'case') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Oui' : null;
            } elseif ($f['type'] === 'mois' && preg_match('/^(\d{4})-(\d{2})$/', (string) $value, $m)) {
                $value = Carbon::create((int) $m[1], (int) $m[2], 1)->locale('fr')->translatedFormat('F Y');
            } elseif ($f['type'] === 'date' && filled($value)) {
                $value = Carbon::parse($value)->format('d/m/Y');
            }
            if (filled($value)) {
                $values[$f['libelle']] = (string) $value;
            }
        }

        return $values;
    }
}
