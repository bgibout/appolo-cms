<?php

namespace Appolo\Cms\Filament\Resources\PaquetImports\Pages;

use Appolo\Cms\Filament\Resources\PaquetImports\PaquetImportResource;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Paquet\Exporteur;
use Appolo\Cms\Paquet\PaquetDeSite;
use Appolo\Cms\Paquet\Simulation;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ListPaquetImports extends ListRecords
{
    protected static string $resource = PaquetImportResource::class;

    protected static ?string $title = 'Paquet de site';

    public function getSubheading(): ?string
    {
        return 'Le paquet emporte pages, guides, réalisations, menus, redirections, réglages, thème et médias. Jamais les comptes, les demandes reçues, les révisions ni les secrets.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exporter')->label('Exporter le site')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(function () {
                    $nom = Str::slug(Setting::siteName()).'-'.now()->format('Y-m-d-His').'.cmspack.zip';
                    $fichier = Storage::disk('local')->path('paquets/export-'.Str::random(12).'.cmspack.zip');
                    @mkdir(dirname($fichier), 0775, true);
                    (new Exporteur)->exporter($fichier);

                    return response()->download($fichier, $nom, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
                }),
            Action::make('importer')->label('Importer un paquet')->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Importer un paquet de site')
                ->modalDescription('L\'import commence par une simulation : vous verrez tout ce qui changerait avant de confirmer.')
                ->modalSubmitActionLabel('Simuler l\'import')
                ->schema([
                    FileUpload::make('fichier')->label('Paquet (.cmspack.zip)')->required()->disk('local')->directory('paquets/arrivee')
                        ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/octet-stream'])
                        ->maxSize(512 * 1024)->storeFileNamesIn('nom'),
                    Radio::make('mode')->label('Mode')->required()->default(Page::query()->exists() ? 'mise-a-jour' : 'installation')
                        ->options(Simulation::MODES)
                        ->descriptions([
                            'installation' => 'Sur un CMS vierge : tout le paquet est installé, les pages de démonstration sont retirées.',
                            'mise-a-jour' => 'Vous choisissez pour chaque contenu : remplacer, ajouter si nouveau, ou ignorer.',
                            'remplacement' => 'Le site prend le contenu du paquet ; les pages absentes du paquet passent en brouillon (jamais effacées).',
                        ]),
                ])
                ->action(function (array $data) {
                    $chemin = (string) $data['fichier'];
                    try {
                        $journal = PaquetDeSite::preparer(Storage::disk('local')->path($chemin), (string) ($data['nom'] ?? basename($chemin)), (string) $data['mode'], auth()->id());
                    } catch (\RuntimeException $e) {
                        Notification::make()->danger()->title('Paquet refusé')->body($e->getMessage())->persistent()->send();

                        return;
                    } finally {
                        Storage::disk('local')->delete($chemin);
                    }

                    $this->redirect(PaquetImportResource::getUrl('simulation', ['record' => $journal]));
                }),
        ];
    }
}
