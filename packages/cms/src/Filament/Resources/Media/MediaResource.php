<?php

namespace Appolo\Cms\Filament\Resources\Media;

use Appolo\Cms\Filament\Resources\Media\Pages\EditMedia;
use Appolo\Cms\Filament\Resources\Media\Pages\ListMedia;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\MediaFolder;
use Appolo\Cms\Support\MediaStore;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Médiathèque : envoi multiple, conversion WebP, texte alternatif, point focal, usages et remplacement du fichier. */
class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'média';

    protected static ?string $pluralModelLabel = 'médiathèque';

    protected static ?string $navigationLabel = 'Médiathèque';

    protected static ?string $slug = 'medias';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Fichier')->columnSpan(1)->schema([
                    Text::make(fn (Media $record) => new HtmlString($record->type === 'video'
                        ? '<video src="'.e($record->url()).'" controls muted style="width:100%;border-radius:8px"></video>'
                        : '<img src="'.e($record->url(960)).'" alt="" style="width:100%;border-radius:8px;background:#f3f4f6">')),
                    Text::make(fn (Media $record) => Media::TYPES[$record->type].' · '.$record->humanSize().($record->width ? ' · '.$record->width.' × '.$record->height.' px' : '')),
                    Text::make(fn (Media $record) => new HtmlString('Adresse : <code style="word-break:break-all">'.e(strtok($record->url(), '?')).'</code>')),
                ]),
                Section::make('Description')->columnSpan(2)->columns(2)->schema([
                    TextInput::make('name')->label('Nom dans la médiathèque')->required()->maxLength(160),
                    Select::make('folder_id')->label('Dossier')->relationship('folder', 'name')->searchable()->preload()
                        ->createOptionForm([TextInput::make('name')->label('Nom du dossier')->required()->maxLength(80)->unique('media_folders', 'name')]),
                    TextInput::make('alt')->label('Texte alternatif')->maxLength(250)->columnSpanFull()
                        ->required(fn (Media $record) => $record->isImage())
                        ->helperText('Ce que montre l\'image, pour les lecteurs d\'écran et Google. Obligatoire pour une image.'),
                    TextInput::make('caption')->label('Légende')->maxLength(250),
                    TextInput::make('credit')->label('Crédit')->maxLength(160),
                    TextInput::make('focal_x')->label('Point focal horizontal (%)')->numeric()->minValue(0)->maxValue(100)->required()
                        ->visible(fn (Media $record) => $record->type === 'image')->helperText('0 = bord gauche, 100 = bord droit. Garde le sujet visible au recadrage.'),
                    TextInput::make('focal_y')->label('Point focal vertical (%)')->numeric()->minValue(0)->maxValue(100)->required()
                        ->visible(fn (Media $record) => $record->type === 'image')->helperText('0 = haut, 100 = bas.'),
                ]),
                Section::make('Utilisé dans')->columnSpanFull()->schema([
                    UnorderedList::make(fn (Media $record) => $record->usages() ?: ['Aucune page, aucun menu.']),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('apercu')->label('')->state(fn (Media $record) => $record->isImage() ? $record->url($record->variants[0] ?? null) : null)
                    ->imageHeight(56)->width(90)->extraImgAttributes(['style' => 'object-fit:cover;border-radius:6px']),
                TextColumn::make('name')->label('Nom')->searchable(['name', 'alt', 'original_name'])->weight('medium')
                    ->description(fn (Media $record) => $record->alt ?: ($record->isImage() ? '⚠ Texte alternatif manquant' : null)),
                TextColumn::make('type')->label('Type')->badge()->formatStateUsing(fn (string $state) => Media::TYPES[$state] ?? $state),
                TextColumn::make('folder.name')->label('Dossier')->placeholder('—')->toggleable(),
                TextColumn::make('size')->label('Poids')->formatStateUsing(fn (Media $record) => $record->humanSize())->sortable(),
                TextColumn::make('usages')->label('Utilisé')->state(fn (Media $record) => count($record->usages()))->alignCenter()
                    ->formatStateUsing(fn (int $state) => $state ? $state.' fois' : 'Non'),
                TextColumn::make('created_at')->label('Ajouté')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->label('Type')->options(Media::TYPES),
                SelectFilter::make('folder_id')->label('Dossier')->relationship('folder', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('supprimer')->label('Supprimer')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->requiresConfirmation()->modalDescription('Les médias encore utilisés dans une page ou un menu sont conservés.')
                    ->action(fn (Collection $records) => self::deleteUnused($records)),
                BulkAction::make('ranger')->label('Ranger dans un dossier')->icon(Heroicon::OutlinedFolder)
                    ->schema([Select::make('folder_id')->label('Dossier')->options(fn () => MediaFolder::orderBy('name')->pluck('name', 'id'))])
                    ->action(fn (Collection $records, array $data) => Media::whereKey($records->modelKeys())->update(['folder_id' => $data['folder_id']])),
            ]);
    }

    /** Envoi de plusieurs fichiers à la fois. */
    public static function uploadAction(): Action
    {
        return Action::make('envoyer')->label('Envoyer des fichiers')->icon(Heroicon::OutlinedArrowUpTray)
            ->schema([
                FileUpload::make('fichiers')->label('Fichiers')->multiple()->required()->storeFiles(false)->maxFiles(30)
                    ->acceptedFileTypes(MediaStore::ACCEPTED)->maxSize(fn () => intdiv(MediaStore::maxBytes(), 1024))
                    ->helperText('JPEG, PNG, WebP, GIF, SVG ou MP4. Les images sont converties en WebP. Pensez au texte alternatif ensuite.'),
                Select::make('folder_id')->label('Dossier')->options(fn () => MediaFolder::orderBy('name')->pluck('name', 'id')),
            ])
            ->action(function (array $data): void {
                $ok = 0;
                $errors = [];
                foreach ($data['fichiers'] as $file) {
                    /** @var TemporaryUploadedFile $file */
                    try {
                        MediaStore::create($file->getRealPath(), $file->getClientOriginalName(), ['folder_id' => $data['folder_id'] ?? null]);
                        $ok++;
                    } catch (\InvalidArgumentException $e) {
                        $errors[] = $file->getClientOriginalName().' : '.$e->getMessage();
                    }
                }
                Notification::make()->title($ok.' fichier'.($ok > 1 ? 's' : '').' ajouté'.($ok > 1 ? 's' : ''))
                    ->body($errors ? implode("\n", $errors) : null)->{$errors ? 'warning' : 'success'}()->send();
            });
    }

    /** Remplace le fichier sans changer son adresse (une capture de l'appli mise à jour, par exemple). */
    public static function replaceAction(): Action
    {
        return Action::make('remplacer')->label('Remplacer le fichier')->icon(Heroicon::OutlinedArrowPath)->color('gray')
            ->schema([
                FileUpload::make('fichier')->label('Nouveau fichier, du même type')->required()->storeFiles(false)
                    ->acceptedFileTypes(MediaStore::ACCEPTED)->maxSize(fn () => intdiv(MediaStore::maxBytes(), 1024)),
            ])
            ->action(function (Media $record, array $data, $livewire): void {
                /** @var TemporaryUploadedFile $file */
                $file = $data['fichier'];
                try {
                    MediaStore::replace($record, $file->getRealPath(), $file->getClientOriginalName());
                    Notification::make()->success()->title('Fichier remplacé, même adresse')->send();
                    $livewire->redirect(self::getUrl('edit', ['record' => $record]));
                } catch (\InvalidArgumentException $e) {
                    Notification::make()->danger()->title('Fichier refusé')->body($e->getMessage())->send();
                }
            });
    }

    public static function deleteUnused(Collection $records): void
    {
        $kept = $records->filter(fn (Media $m) => $m->isUsed());
        $records->diff($kept)->each->delete();
        $n = $records->count() - $kept->count();
        Notification::make()->title($n.' média'.($n > 1 ? 's' : '').' supprimé'.($n > 1 ? 's' : ''))
            ->body($kept->isNotEmpty() ? 'Conservés car utilisés : '.$kept->pluck('name')->join(', ') : null)
            ->{$kept->isNotEmpty() ? 'warning' : 'success'}()->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }
}
