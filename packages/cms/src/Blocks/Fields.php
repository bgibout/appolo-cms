<?php

namespace Appolo\Cms\Blocks;

use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Support\MediaStore;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Champs réutilisés par les blocs : choix d'un média, liens, boutons, icônes et options d'affichage communes. */
class Fields
{
    public const ICONS = [
        'ecran' => 'Écran', 'tv' => 'Télévision', 'image' => 'Image', 'video' => 'Vidéo', 'calendrier' => 'Calendrier',
        'horloge' => 'Horloge', 'meteo' => 'Météo', 'equipe' => 'Équipe', 'cadenas' => 'Cadenas', 'bouclier' => 'Bouclier',
        'graphique' => 'Graphique', 'check' => 'Coche', 'eclair' => 'Éclair', 'wifi' => 'Réseau', 'rafraichir' => 'Mise à jour',
        'palette' => 'Couleurs', 'qrcode' => 'QR code', 'localisation' => 'Lieu', 'telephone' => 'Téléphone', 'mail' => 'E-mail',
        'euro' => 'Prix', 'support' => 'Support', 'france' => 'France', 'usine' => 'Industrie', 'boutique' => 'Commerce',
        'batiment' => 'Bâtiment', 'casque' => 'Sécurité', 'liste' => 'Liste',
        'mobile' => 'Mobile', 'code' => 'Code', 'cadeau' => 'Cadeau', 'megaphone' => 'Communication',
        'verre' => 'Verre', 'souffle' => 'Souffle', 'pouce' => 'Pouce levé', 'musique' => 'Musique', 'ballon' => 'Ballon',
        'mairie' => 'Mairie', 'voiture' => 'Voiture', 'balance' => 'Balance', 'coeur' => 'Cœur', 'message' => 'Message',
        'outil' => 'Outil', 'etiquette' => 'Étiquette de prix', 'graine' => 'Graine', 'pot' => 'Pot de fleurs', 'plante' => 'Plante', 'arbre' => 'Arbre',
    ];

    /** Options communes à tous les blocs, rangées sous « options » dans les données du bloc. */
    public static function options(): Section
    {
        return Section::make('Affichage')->statePath('options')->collapsed()->compact()->columns(4)->schema([
            Select::make('fond')->label('Fond')->options(['clair' => 'Clair', 'teinte' => 'Teinté', 'sombre' => 'Sombre', 'bleu' => 'Couleur principale', 'accent' => 'Couleur des boutons'])->default('clair')->selectablePlaceholder(false),
            Select::make('espacement')->label('Espacement')->options(['compact' => 'Compact', 'normal' => 'Normal', 'large' => 'Large'])->default('normal')->selectablePlaceholder(false),
            TextInput::make('ancre')->label('Ancre')->prefix('#')->maxLength(60)->rule('regex:/^[a-z0-9-]*$/')->helperText('Pour un lien vers ce bloc.'),
            self::media('fond_media', 'Photo de fond')->columnSpan(2)->live()->helperText('Derrière le bloc, sur toute la largeur, sous un voile à la couleur du fond choisi.'),
            TextInput::make('voile')->label('Voile (%)')->numeric()->minValue(0)->maxValue(100)->default(80)->helperText('100 : la photo ne se voit plus.')->visible(fn ($get) => filled($get('fond_media'))),
            Toggle::make('titre_centre')->label('Titre de section centré'),
            Toggle::make('sans_animation')->label('Sans animation')->helperText('Si les animations du site sont activées.'),
            Toggle::make('masque')->label('Masquer ce bloc')->helperText('Il reste dans la page, sans s\'afficher.'),
            DatePicker::make('visible_du')->label('Afficher à partir du')->native(false)->displayFormat('d/m/Y'),
            DatePicker::make('visible_au')->label('Jusqu\'au')->native(false)->displayFormat('d/m/Y')->afterOrEqual('visible_du'),
        ]);
    }

    /** Choix d'un média de la médiathèque, avec vignette et envoi d'un nouveau fichier sans quitter la page. */
    public static function media(string $name = 'media', string $label = 'Image', array $types = ['image', 'svg']): Select
    {
        return Select::make($name)->label($label)
            ->searchable()->preload(false)->allowHtml()->native(false)
            ->getSearchResultsUsing(fn (string $search) => self::mediaOptions(Media::whereIn('type', $types)
                ->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('alt', 'like', "%$search%"))->latest()->limit(30)->get()))
            ->options(fn () => self::mediaOptions(Media::whereIn('type', $types)->latest()->limit(30)->get()))
            ->getOptionLabelUsing(fn ($value) => ($m = Media::find($value)) ? self::mediaLabel($m) : null)
            ->createOptionForm([
                FileUpload::make('fichier')->label('Fichier')->required()->storeFiles(false)
                    ->acceptedFileTypes(in_array('video', $types, true) ? ['video/mp4'] : ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml'])
                    ->maxSize(fn () => intdiv(MediaStore::maxBytes(), 1024)),
                TextInput::make('alt')->label('Texte alternatif')->required(! in_array('video', $types, true))->maxLength(250)
                    ->helperText('Ce que montre l\'image, pour les lecteurs d\'écran et Google.'),
            ])
            ->createOptionUsing(function (array $data): int {
                /** @var TemporaryUploadedFile $file */
                $file = $data['fichier'];

                return MediaStore::create($file->getRealPath(), $file->getClientOriginalName(), ['alt' => $data['alt'] ?? null])->id;
            })
            ->createOptionModalHeading('Envoyer un fichier');
    }

    public static function video(string $name = 'media', string $label = 'Vidéo'): Select
    {
        return self::media($name, $label, ['video']);
    }

    private static function mediaOptions($media): array
    {
        return $media->mapWithKeys(fn (Media $m) => [$m->id => self::mediaLabel($m)])->all();
    }

    private static function mediaLabel(Media $m): string
    {
        $thumb = $m->isImage()
            ? '<img src="'.e($m->url($m->variants[0] ?? null)).'" alt="" style="width:44px;height:30px;object-fit:cover;border-radius:4px;flex:none">'
            : '<span style="width:44px;height:30px;border-radius:4px;background:#e5e7eb;display:grid;place-items:center;font-size:10px;flex:none">MP4</span>';

        return (string) new HtmlString('<span style="display:flex;gap:10px;align-items:center">'.$thumb.'<span>'.e($m->name).'</span></span>');
    }

    /** Adresse d'un lien : page du site, ancre ou lien complet. */
    public static function link(string $name = 'lien', string $label = 'Lien'): TextInput
    {
        return TextInput::make($name)->label($label)->maxLength(500)
            ->datalist(fn () => Page::query()->orderBy('path')->pluck('path')->all())
            ->rule('regex:/^(\/|#|https?:\/\/|mailto:|tel:)/')
            ->placeholder('/tarifs, #faq ou https://…');
    }

    public static function buttons(int $max = 2): Repeater
    {
        return Repeater::make('boutons')->label('Boutons')->maxItems($max)->defaultItems(0)->reorderable()->columns(3)
            ->addActionLabel('Ajouter un bouton')
            ->schema([
                TextInput::make('libelle')->label('Texte')->required()->maxLength(40),
                self::link()->required(),
                Select::make('style')->label('Style')->options(['principal' => 'Principal', 'secondaire' => 'Secondaire', 'lien' => 'Lien simple (souligné, avec une flèche)'])->default('principal')->selectablePlaceholder(false),
            ]);
    }

    public static function icon(string $name = 'icone'): Select
    {
        return Select::make($name)->label('Icône')->options(self::ICONS)->searchable();
    }

    public static function pages(string $name = 'pages', string $label = 'Pages'): Select
    {
        return Select::make($name)->label($label)->multiple()->searchable()
            ->options(fn () => Page::query()->orderBy('path')->get()->mapWithKeys(fn (Page $p) => [$p->id => $p->title.' ('.$p->path.')'])->all());
    }

    public static function screenFormat(string $name = 'format'): Select
    {
        return Select::make($name)->label('Cadre')->options(['telephone' => 'Téléphone (jeu côté joueur)', 'paysage' => 'Écran paysage', 'portrait' => 'Écran portrait', 'tablette' => 'Tablette (proportions de la capture)'])->default('paysage')->selectablePlaceholder(false);
    }

    public static function row(array $fields, int $columns = 2): Grid
    {
        return Grid::make($columns)->schema($fields);
    }
}
