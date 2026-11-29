<?php

namespace Appolo\Cms\Console\Commands;

use Appolo\Cms\Models\Media;
use Appolo\Cms\Support\MediaStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Met à jour les visuels du site à adresse constante, à partir d'un dossier de fichiers fournis (maquette,
 * captures refaites…). Chaque fichier remplace le média de même nom d'origine ; seul un fichier modifié depuis
 * le dernier passage est repris (empreintes dans storage/app/cms-visuels.json). Un fichier textes.json facultatif
 * dans le dossier donne le texte alternatif de chaque fichier : {"accueil.jpg": "Écran d'accueil…"}.
 * Les fichiers sans média correspondant sont signalés, jamais créés : la médiathèque reste maîtresse.
 */
class Visuels extends Command
{
    protected $signature = 'cms:visuels {dossier : dossier des fichiers fournis} {--tout : reprend aussi les fichiers inchangés} {--simulation : affiche ce qui serait fait}';

    protected $description = 'Remplace les visuels du site par la dernière version fournie, sans changer leur adresse';

    private const MARQUES = 'cms-visuels.json';

    public function handle(): int
    {
        $dossier = rtrim((string) $this->argument('dossier'), '/');
        if (! is_dir($dossier)) {
            $this->error("Dossier introuvable : $dossier");

            return self::FAILURE;
        }

        $marques = json_decode((string) Storage::disk('local')->get(self::MARQUES), true) ?: [];
        $textes = is_file("$dossier/textes.json") ? (json_decode((string) file_get_contents("$dossier/textes.json"), true) ?: []) : [];
        $simulation = (bool) $this->option('simulation');
        $faits = $inconnus = $erreurs = 0;

        foreach (File::files($dossier) as $fichier) {
            $nom = $fichier->getFilename();
            if ($nom === 'textes.json' || str_starts_with($nom, '.')) {
                continue;
            }
            $media = Media::where('original_name', $nom)->first();
            if (! $media) {
                $this->line("<comment>Sans média :</comment> $nom");
                $inconnus++;

                continue;
            }
            $empreinte = md5_file($fichier->getPathname());
            if (! $this->option('tout') && ($marques[$nom] ?? null) === $empreinte) {
                continue;
            }
            if ($simulation) {
                $this->line("À mettre à jour : $nom");
                $faits++;

                continue;
            }

            try {
                MediaStore::replace($media, $fichier->getPathname(), $nom);
                if (filled($textes[$nom] ?? null)) {
                    $media->update(['alt' => mb_substr((string) $textes[$nom], 0, 250)]);
                }
                $marques[$nom] = $empreinte;
                $this->line("Mis à jour : $nom");
                $faits++;
            } catch (\InvalidArgumentException $e) {
                $this->error("$nom : ".$e->getMessage());
                $erreurs++;
            }
        }

        if (! $simulation) {
            Storage::disk('local')->put(self::MARQUES, json_encode($marques, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        $this->info(($faits ? "$faits visuel(s) ".($simulation ? 'à mettre à jour' : 'mis à jour') : 'Visuels déjà à jour')
            .($inconnus ? ", $inconnus fichier(s) sans média" : '').'.');

        return $erreurs ? self::FAILURE : self::SUCCESS;
    }
}
