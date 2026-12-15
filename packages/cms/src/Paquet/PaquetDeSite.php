<?php

namespace Appolo\Cms\Paquet;

use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\PaquetImport;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Point d'entrée unique du paquet de site, pour l'admin, la ligne de commande et l'installateur :
 * préparer (garder le fichier et calculer la simulation), importer (avec les choix), annuler (le dernier import).
 */
class PaquetDeSite
{
    private const TABLES = ['page' => 'pages', 'guide' => 'guides', 'realisation' => 'realisations', 'media' => 'media', 'menu' => 'menus', 'redirection' => 'redirects',
        'categorie' => 'boutique_categories', 'produit' => 'boutique_produits'];

    /** Garde le paquet dans storage/app/paquets/{id}/ et calcule la simulation. Un paquet illisible est refusé. */
    public static function preparer(string $fichier, string $nom, string $mode, ?int $userId = null): PaquetImport
    {
        if (! array_key_exists($mode, Simulation::MODES)) {
            throw new RuntimeException("Mode inconnu : $mode (".implode(', ', array_keys(Simulation::MODES)).').');
        }
        $paquet = new Paquet($fichier); // contrôle le format et les empreintes avant de garder quoi que ce soit
        $journal = PaquetImport::create(['user_id' => $userId, 'fichier_nom' => $nom, 'chemin' => '', 'mode' => $mode, 'statut' => 'simule']);
        $chemin = $journal->dossier().'/paquet.cmspack.zip';
        Storage::disk('local')->put($chemin, (string) file_get_contents($fichier));
        $simulation = Simulation::calculer($paquet, $mode);
        $journal->update(['chemin' => $chemin, 'simulation' => $simulation, 'choix' => Simulation::choixParDefaut($simulation)]);

        return $journal;
    }

    public static function paquet(PaquetImport $journal): Paquet
    {
        return new Paquet(Storage::disk('local')->path($journal->chemin));
    }

    /** Recalcule la simulation (le site a pu changer depuis), puis importe avec les choix donnés. */
    public static function importer(PaquetImport $journal, array $choix = []): PaquetImport
    {
        if ($journal->statut !== 'simule') {
            throw new RuntimeException('Cet import a déjà été '.mb_strtolower(PaquetImport::STATUTS[$journal->statut] ?? $journal->statut).'.');
        }
        $journal->update(['choix' => array_merge((array) $journal->choix, $choix)]);
        $paquet = self::paquet($journal);
        $journal->update(['simulation' => Simulation::calculer($paquet, $journal->mode)]);

        try {
            $resultat = (new Importeur($paquet, $journal))->appliquer();
        } catch (\Throwable $e) {
            $journal->update(['statut' => 'echec', 'erreur' => $e->getMessage()]);
            throw $e;
        }
        $journal->update(['statut' => 'applique', 'applique_le' => now(), 'operations' => $resultat['operations'],
            'resultat' => ['compte' => $resultat['compte'], 'avertissements' => $resultat['avertissements']]]);

        return $journal;
    }

    /**
     * Remet le site dans l'état d'avant l'import : contenus créés supprimés, contenus modifiés remis tels quels
     * (attributs bruts), contenus supprimés recréés, fichiers de médias remplacés remis en place, réglages rétablis.
     */
    public static function annuler(PaquetImport $journal): PaquetImport
    {
        if (! $journal->annulable()) {
            throw new RuntimeException('Seul le dernier import appliqué peut être annulé.');
        }
        $disque = Storage::disk('public');
        DB::transaction(function () use ($journal, $disque) {
            foreach (array_reverse((array) $journal->operations) as $op) {
                $type = $op['type'];
                if ($type === 'reglage') {
                    $op['existait'] ? Setting::put([$op['cle'] => $op['avant']]) : Setting::query()->where('key', $op['cle'])->delete();

                    continue;
                }
                $table = self::TABLES[$type] ?? throw new RuntimeException("Opération inconnue : $type");
                match ($op['action']) {
                    'cree' => self::supprimer($type, (int) $op['id']),
                    'modifie' => DB::table($table)->where('id', $op['id'])->update($op['avant']),
                    'supprime' => DB::table($table)->insert($op['avant']),
                };
                if ($type === 'media' && $op['action'] === 'modifie') {
                    $uuid = (string) DB::table('media')->where('id', $op['id'])->value('uuid');
                    $disque->deleteDirectory("media/$uuid");
                    foreach (Storage::disk('local')->files($op['fichiers']) as $chemin) {
                        $disque->put("media/$uuid/".basename($chemin), (string) Storage::disk('local')->get($chemin));
                    }
                }
            }
        });
        Cache::forget('settings');
        Cache::forget('menus');
        Media::flushCache();
        $journal->update(['statut' => 'annule', 'annule_le' => now()]);

        return $journal;
    }

    private static function supprimer(string $type, int $id): void
    {
        $classe = ['page' => Page::class, 'guide' => Guide::class, 'realisation' => Realisation::class, 'media' => Media::class, 'menu' => Menu::class, 'redirection' => Redirect::class,
            'categorie' => ProduitCategorie::class, 'produit' => Produit::class][$type];
        // Par le modèle : un média emporte ses fichiers, une page ses révisions.
        $classe::query()->find($id)?->delete();
    }
}
