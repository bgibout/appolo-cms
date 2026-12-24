<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Support\Texte;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\HtmlString;

/**
 * Un tutoriel en vidéo et en version écrite : lecteur YouTube avec ses chapitres, étapes numérotées avec captures, cas particuliers.
 * Rien n'est demandé à YouTube avant que le visiteur lance la vidéo. Le numéro du tuto et ses voisins viennent du bloc
 * « Sommaire de tutoriels » de la page parente.
 */
class Tutoriel extends Block
{
    public static function name(): string
    {
        return 'tutoriel';
    }

    public static function label(): string
    {
        return 'Tutoriel';
    }

    public static function icon(): string
    {
        return 'heroicon-o-academic-cap';
    }

    public static function fields(): array
    {
        $aide = 'Un point par ligne. **Libellé** met en gras, [texte](/adresse) crée un lien.';

        return [
            TextInput::make('titre')->label('Titre')->required()->maxLength(140),
            Textarea::make('intro')->label('Introduction')->rows(2)->maxLength(400),
            Fields::row([
                TextInput::make('youtube')->label('Vidéo YouTube')->maxLength(200)->placeholder('https://www.youtube.com/watch?v=…')->rule(fn () => function (string $attribute, $value, \Closure $fail): void {
                    if (filled($value) && ! self::youtube($value)) {
                        $fail('Collez l\'adresse de la vidéo sur YouTube.');
                    }
                }),
                TextInput::make('duree')->label('Durée')->maxLength(8)->placeholder('5:04')->rule('regex:/^\d{1,2}(:\d{2}){1,2}$/'),
                Fields::media('media', 'Image de la vidéo'),
                DatePicker::make('publie_le')->label('Vidéo publiée le')->native(false)->displayFormat('d/m/Y'),
                TextInput::make('public')->label('Pour qui')->maxLength(100)->placeholder('Opérateur et gestionnaire'),
                TextInput::make('formule')->label('Condition d\'accès')->maxLength(60)->placeholder('Toutes les formules'),
            ]),
            Textarea::make('chapitres')->label('Chapitres')->rows(5)->placeholder("0:00 Introduction\n0:17 Ouvrir l'e-mail")->helperText('Une ligne par chapitre, comme dans la description YouTube.'),
            Textarea::make('avant')->label('Avant de commencer')->rows(3)->maxLength(800)->helperText('**Libellé** met en gras, [texte](/adresse) crée un lien.'),
            TextInput::make('etapes_titre')->label('Titre des étapes')->maxLength(120)->placeholder('Étape par étape'),
            Repeater::make('etapes')->label('Étapes')->columns(2)->defaultItems(0)->maxItems(20)->reorderable()->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['titre'] ?? null)->addActionLabel('Ajouter une étape')->schema([
                TextInput::make('titre')->label('Titre')->required()->maxLength(120),
                TextInput::make('temps')->label('Passage de la vidéo')->maxLength(8)->placeholder('1:29')->rule('regex:/^\d{1,2}(:\d{2}){1,2}$/'),
                Textarea::make('texte')->label('Points')->rows(4)->maxLength(1200)->helperText($aide)->columnSpanFull(),
                Fields::media('media', 'Capture')->columnSpanFull(),
            ]),
            TextInput::make('cas_titre')->label('Titre des cas particuliers')->maxLength(120)->placeholder('Et si…'),
            Repeater::make('cas')->label('Cas particuliers')->columns(2)->defaultItems(0)->maxItems(12)->reorderable()->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['titre'] ?? null)->addActionLabel('Ajouter un cas')->schema([
                TextInput::make('titre')->label('Titre')->required()->maxLength(120),
                TextInput::make('temps')->label('Passage de la vidéo')->maxLength(8)->placeholder('3:24')->rule('regex:/^\d{1,2}(:\d{2}){1,2}$/'),
                Textarea::make('texte')->label('Texte')->rows(3)->maxLength(600)->columnSpanFull(),
            ]),
            Repeater::make('liens')->label('À lire aussi')->columns(2)->defaultItems(0)->maxItems(8)->reorderable()->addActionLabel('Ajouter un lien')
                ->schema([TextInput::make('libelle')->label('Libellé')->required()->maxLength(80), Fields::link()->required()]),
        ];
    }

    public static function sample(): array
    {
        return [
            'titre' => 'Prendre l\'outil en main', 'intro' => 'De la première connexion au premier résultat.', 'duree' => '4:20', 'public' => 'Tous les utilisateurs',
            'chapitres' => "0:00 Introduction\n0:40 Se connecter\n1:30 Lire le tableau de bord", 'avant' => 'Il vous faut votre adresse e-mail et votre **mot de passe**.',
            'etapes' => [
                ['titre' => 'Connectez-vous', 'temps' => '0:40', 'texte' => "Saisissez votre adresse.\nCliquez sur **Se connecter**."],
                ['titre' => 'Lisez le tableau de bord', 'temps' => '1:30', 'texte' => 'Un clic sur un chiffre ouvre le détail.'],
            ],
            'cas' => [['titre' => 'Vous avez oublié votre mot de passe', 'texte' => 'Cliquez sur **Mot de passe oublié**.']],
        ];
    }

    /** Identifiant de la vidéo, à partir de son adresse YouTube ou de l'identifiant lui-même. */
    public static function youtube(?string $valeur): ?string
    {
        return preg_match('~(?:^|v=|youtu\.be/|embed/|shorts/)([\w-]{11})(?:$|[?&#])~', trim((string) $valeur), $m) ? $m[1] : null;
    }

    /** « 1:29 » en secondes. */
    public static function secondes(?string $temps): ?int
    {
        return preg_match('/^\d{1,2}(:\d{2}){1,2}$/', trim((string) $temps)) ? array_reduce(explode(':', trim($temps)), fn (int $s, string $n) => $s * 60 + (int) $n, 0) : null;
    }

    /** Durée lisible : « 5 min 04 ». */
    public static function duree(?string $temps): ?string
    {
        return ($s = self::secondes($temps)) ? intdiv($s, 60)." min\u{00A0}".sprintf('%02d', $s % 60) : null;
    }

    /** @return list<array{temps: string, secondes: int, nom: string}> */
    public static function chapitres(array $data): array
    {
        preg_match_all('/^\s*(\d{1,2}(?::\d{2}){1,2})\s+(.+?)\s*$/mu', (string) ($data['chapitres'] ?? ''), $lignes, PREG_SET_ORDER);

        return array_map(fn (array $l) => ['temps' => $l[1], 'secondes' => (int) self::secondes($l[1]), 'nom' => $l[2]], $lignes);
    }

    /** Texte saisi, échappé, avec ses **libellés** en gras et ses [liens](/adresse). */
    public static function enrichi(?string $texte): HtmlString
    {
        $html = e(Texte::insecables((string) $texte));
        $html = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $html);

        return new HtmlString(preg_replace('~\[([^\]]+)\]\(((?:/(?!/)|#|https?://)[^\s)]*)\)~u', '<a href="$2">$1</a>', $html));
    }

    /** @return list<string> */
    public static function points(?string $texte): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $texte)), 'strlen'));
    }

    /** Lien vers la vidéo sur YouTube, au passage voulu : il sert sans JavaScript et porte l'instant pour le lecteur. */
    public static function lien(string $id, int $secondes = 0): string
    {
        return 'https://www.youtube.com/watch?v='.$id.($secondes ? '&t='.$secondes.'s' : '');
    }

    /** Premier bloc Tutoriel d'une page. */
    public static function de(Page $page): ?array
    {
        return collect($page->visibleBlocks())->firstWhere('type', self::name())['data'] ?? null;
    }

    /** Données structurées de la vidéo (schema.org VideoObject) ; il faut la vidéo, son image et sa date de publication. */
    public static function donnees(array $data, ?Page $page): ?array
    {
        $id = self::youtube($data['youtube'] ?? null);
        $image = Media::cached($data['media'] ?? null);
        if (! $id || ! $image || blank($data['publie_le'] ?? null)) {
            return null;
        }
        $s = self::secondes($data['duree'] ?? null);

        return array_filter([
            '@'.'context' => 'https://schema.org', '@type' => 'VideoObject',
            'name' => Texte::sansEmphase($data['titre'] ?? $page?->title),
            'description' => ($data['intro'] ?? null) ?: ($page?->seo('description') ?: $page?->title),
            'thumbnailUrl' => [url($image->url(1600))],
            'uploadDate' => substr((string) $data['publie_le'], 0, 10),
            'duration' => $s ? 'PT'.intdiv($s, 60).'M'.($s % 60).'S' : null,
            'embedUrl' => 'https://www.youtube-nocookie.com/embed/'.$id,
            'inLanguage' => 'fr-FR',
        ]);
    }
}
