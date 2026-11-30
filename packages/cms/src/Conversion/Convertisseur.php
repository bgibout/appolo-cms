<?php

namespace Appolo\Cms\Conversion;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Paquet\Exporteur;
use Appolo\Cms\Support\MediaStore;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Convertit un site de la famille irisv2-site (IrisPlay, Concours, OSCAR : même éditeur à blocs, mêmes tables) en
 * paquet de site appolo-cms/1, sans toucher ni à l'ancien site ni au site courant.
 *
 * Les lignes sont recopiées telles quelles (mêmes identifiants : menus et blocs gardent leurs références) dans une
 * base SQLite temporaire, les fichiers des médias dans un disque temporaire ; puis les compléments propres au site
 * (ce que l'ancien site écrivait dans son code : nom, logo, thème, catégories de guides, logiciel présenté, blocs
 * renommés) sont appliqués, et l'exporteur habituel du CMS écrit le paquet. Les blocs sont mis à la version
 * courante de leur schéma à la lecture (BlocksCast), comme pour tout contenu.
 *
 * Jamais repris : comptes, demandes, révisions, files et caches. Tout ce qui est laissé de côté figure au rapport.
 */
class Convertisseur
{
    /** Tables reprises, dans l'ordre des clés étrangères. */
    public const TABLES = ['media_folders', 'media', 'pages', 'guides', 'menus', 'redirects', 'settings'];

    /** Tables de l'ancien site qui ne passent jamais dans un paquet. */
    public const IGNOREES = ['users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        'migrations', 'page_revisions', 'demandes', 'sqlite_sequence'];

    /** @var array<string, mixed> */
    private array $rapport = ['lignes' => [], 'tables_ignorees' => [], 'colonnes_ignorees' => [], 'reglages_ignores' => [],
        'blocs_inconnus' => [], 'blocs_renommes' => [], 'blocs_retires' => [], 'blocs_completes' => [], 'medias_sans_fichier' => [], 'complements' => []];

    /**
     * @param  string  $base  base SQLite de l'ancien site (lue seulement)
     * @param  string|null  $stockage  dossier storage/app/public de l'ancien site (fichiers des médias sous media/{uuid})
     * @param  array<string, mixed>  $complements  voir README (cms:convertir)
     * @param  string|null  $dossierComplements  dossier où chercher les fichiers nommés dans les compléments
     */
    public function __construct(
        private readonly string $base,
        private readonly ?string $stockage = null,
        private readonly array $complements = [],
        private readonly ?string $dossierComplements = null,
    ) {}

    /** @return array{manifeste: array, rapport: array} */
    public function convertir(string $sortie): array
    {
        if (! is_file($this->base)) {
            throw new RuntimeException("Base introuvable : {$this->base}");
        }
        $source = new PDO('sqlite:'.$this->base, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $source->exec('PRAGMA query_only = ON');

        $travail = sys_get_temp_dir().'/cms-conversion-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($travail.'/public');
        touch($travail.'/base.sqlite');

        $avant = ['db' => DB::getDefaultConnection(), 'cache' => config('cache.default'), 'public' => config('filesystems.disks.public'),
            'disque' => Storage::disk('public')];
        config([
            'database.connections.cms_conversion' => ['driver' => 'sqlite', 'database' => $travail.'/base.sqlite', 'prefix' => '', 'foreign_key_constraints' => true],
            'cache.default' => 'array',
            'filesystems.disks.public' => [...(array) $avant['public'], 'driver' => 'local', 'root' => $travail.'/public'],
        ]);
        Storage::forgetDisk('public');
        DB::setDefaultConnection('cms_conversion');
        Cache::forget('settings');
        try {
            Artisan::call('migrate', ['--database' => 'cms_conversion', '--force' => true]);
            $this->copierTables($source);
            $this->copierFichiers();
            $this->appliquerComplements();
            Cache::forget('settings');
            File::ensureDirectoryExists(dirname($sortie));
            $manifeste = (new Exporteur)->exporter($sortie);
        } finally {
            DB::setDefaultConnection($avant['db']);
            DB::purge('cms_conversion');
            config(['cache.default' => $avant['cache'], 'filesystems.disks.public' => $avant['public']]);
            Storage::set('public', $avant['disque']);
            Cache::forget('settings');
            File::deleteDirectory($travail);
        }

        return ['manifeste' => $manifeste, 'rapport' => $this->rapport];
    }

    private function copierTables(PDO $source): void
    {
        $tables = $source->query("select name from sqlite_master where type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
        $this->rapport['tables_ignorees'] = array_values(array_diff($tables, self::TABLES, self::IGNOREES));
        $renommes = (array) ($this->complements['blocs'] ?? []);
        $connus = Setting::DEFAULTS;
        foreach (self::TABLES as $table) {
            if (! in_array($table, $tables, true)) {
                continue;
            }
            $cible = Schema::getColumnListing($table);
            $lignes = $source->query('select * from "'.$table.'"')->fetchAll(PDO::FETCH_ASSOC);
            $absentes = array_diff(array_keys($lignes[0] ?? []), $cible);
            if ($absentes) {
                $this->rapport['colonnes_ignorees'][$table] = array_values($absentes);
            }
            $n = 0;
            foreach ($lignes as $ligne) {
                $ligne = array_intersect_key($ligne, array_flip($cible));
                if ($table === 'settings' && ! array_key_exists($ligne['key'], $connus)) {
                    $this->rapport['reglages_ignores'][] = $ligne['key'];

                    continue;
                }
                if (in_array($table, ['pages', 'guides'], true)) {
                    // Pages : `updated_by` renvoie à un compte de l'ancien site, jamais repris.
                    unset($ligne['updated_by']);
                    $ligne['blocks'] = $this->blocs($ligne['blocks'] ?? null, $renommes, $table.' '.($ligne['path'] ?? $ligne['slug'] ?? $ligne['id']));
                }
                DB::table($table)->insert($ligne);
                $n++;
            }
            $this->rapport['lignes'][$table] = $n;
        }
    }

    /** Renomme les blocs demandés et relève ceux que le CMS ne connaît pas (données gardées, rien d'affiché). */
    private function blocs(?string $json, array $renommes, string $ou): ?string
    {
        if ($json === null) {
            return null;
        }
        $blocs = json_decode($json, true);
        if (! is_array($blocs)) {
            return $json;
        }
        $garder = [];
        foreach ($blocs as $bloc) {
            $type = (string) ($bloc['type'] ?? '');
            // null : bloc retiré (un bloc inconnu du CMS bloque l'import du paquet).
            if (array_key_exists($type, $renommes) && $renommes[$type] === null) {
                $this->rapport['blocs_retires'][$type][] = $ou;

                continue;
            }
            if (isset($renommes[$type])) {
                $this->rapport['blocs_renommes'][$type.' → '.$renommes[$type]] = ($this->rapport['blocs_renommes'][$type.' → '.$renommes[$type]] ?? 0) + 1;
                $bloc['type'] = $type = (string) $renommes[$type];
            }
            if (! Catalogue::find($type)) {
                $this->rapport['blocs_inconnus'][$type][] = $ou;
            }
            $garder[] = $this->completer($bloc, $ou);
        }

        return json_encode($garder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Complément « donnees » : ce que l'ancien site codait en dur dans le gabarit d'un bloc (champs d'un formulaire,
     * étapes…) devient des données du bloc. Chaque règle vise un type de bloc, éventuellement filtré par des valeurs
     * (« si »), et n'écrit que les clés absentes ou vides : une donnée déjà saisie n'est jamais écrasée.
     */
    private function completer(array $bloc, string $ou): array
    {
        foreach ((array) ($this->complements['donnees'] ?? []) as $regle) {
            if (($regle['bloc'] ?? null) !== ($bloc['type'] ?? null)) {
                continue;
            }
            foreach ((array) ($regle['si'] ?? []) as $cle => $valeur) {
                if (($bloc['data'][$cle] ?? null) !== $valeur) {
                    continue 2;
                }
            }
            $ajoutees = [];
            foreach ((array) ($regle['valeurs'] ?? []) as $cle => $valeur) {
                if (blank($bloc['data'][$cle] ?? null)) {
                    $bloc['data'][$cle] = $valeur;
                    $ajoutees[] = $cle;
                }
            }
            if ($ajoutees) {
                $this->rapport['blocs_completes'][$bloc['type'].' ('.$ou.')'] = $ajoutees;
            }
        }

        return $bloc;
    }

    private function copierFichiers(): void
    {
        $disque = Storage::disk('public');
        foreach (DB::table('media')->orderBy('id')->get(['id', 'uuid', 'name']) as $media) {
            $dossier = $this->stockage ? rtrim($this->stockage, '/').'/media/'.$media->uuid : null;
            if (! $dossier || ! is_dir($dossier) || ! glob($dossier.'/*')) {
                $this->rapport['medias_sans_fichier'][] = $media->name.' ('.$media->uuid.')';

                continue;
            }
            foreach (glob($dossier.'/*') as $fichier) {
                if (is_file($fichier)) {
                    $disque->put('media/'.$media->uuid.'/'.basename($fichier), file_get_contents($fichier));
                }
            }
        }
    }

    private function appliquerComplements(): void
    {
        $reglages = (array) ($this->complements['reglages'] ?? []);
        foreach (array_keys($reglages) as $cle) {
            if (! array_key_exists($cle, Setting::DEFAULTS)) {
                throw new RuntimeException("Complément : réglage inconnu du CMS « $cle ».");
            }
        }
        if (isset($this->complements['theme'])) {
            $reglages['theme'] = (array) $this->complements['theme'];
        }
        // Fichiers (logo, icône…) : ajoutés à la médiathèque, le réglage reçoit l'identifiant du média.
        foreach ((array) ($this->complements['fichiers'] ?? []) as $cle => $chemin) {
            if (! array_key_exists($cle, Setting::DEFAULTS) || ! str_ends_with($cle, '_media')) {
                throw new RuntimeException("Complément : « $cle » n'est pas un réglage de média du CMS.");
            }
            $fichier = str_starts_with($chemin, '/') ? $chemin : rtrim((string) $this->dossierComplements, '/').'/'.$chemin;
            if (! is_file($fichier)) {
                throw new RuntimeException("Complément : fichier introuvable pour « $cle » : $fichier");
            }
            try {
                $reglages[$cle] = MediaStore::create($fichier, basename($fichier), ['name' => (string) ($this->complements['noms'][$cle] ?? pathinfo($fichier, PATHINFO_FILENAME))])->id;
            } catch (Throwable $e) {
                throw new RuntimeException("Complément : « $cle » refusé par la médiathèque : ".$e->getMessage(), previous: $e);
            }
        }
        if ($reglages) {
            Setting::put($reglages);
        }
        $this->rapport['complements'] = array_keys($reglages);
    }
}
