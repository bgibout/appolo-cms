<?php

namespace Appolo\Cms\Distribution;

use Appolo\Cms\Models\Page;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Agent de mise à jour d'une installation par archive :
 *
 *   {racine}/releases/x.y.z   une version par dossier (les N dernières sont gardées)
 *   {racine}/shared/          .env, storage/, database/database.sqlite, sauvegardes/, mises-a-jour.json
 *   {racine}/current          lien vers la version servie (« Root Directory » CloudPanel : current/public)
 *
 * Une mise à jour télécharge l'archive et la vérifie (signature, empreinte), la décompresse à côté sans toucher au
 * site, copie la base (VACUUM INTO), passe le site en maintenance quelques secondes, migre, bascule le lien, puis
 * contrôle le site (route de santé, accueil, admin, une page par bloc utilisé). En cas d'échec, l'ancienne version et
 * la copie de la base sont remises sans intervention. Chaque opération est notée dans shared/mises-a-jour.json.
 */
class Agent
{
    /** @var list<string> */
    private array $lignes = [];

    /** @var callable|null */
    private $sortie;

    public function __construct(private ?Depot $depot = null, ?callable $sortie = null)
    {
        $this->depot ??= new Depot;
        $this->sortie = $sortie;
    }

    public static function racine(): ?string
    {
        $base = base_path();

        return basename(dirname($base)) === 'releases' && is_link(dirname($base, 2).'/current') ? dirname($base, 2) : null;
    }

    public static function journal(): array
    {
        $fichier = self::racine().'/shared/mises-a-jour.json';

        return is_file($fichier) ? (array) json_decode((string) file_get_contents($fichier), true) : [];
    }

    /** Ce qu'une mise à jour installerait : version actuelle, dernière publiée, nature. */
    public function etat(): array
    {
        $actuelle = Version::actuelle();
        $derniere = $this->depot->fiche();

        return ['actuelle' => $actuelle, 'disponible' => $derniere['version'], 'nature' => Version::nature($actuelle, $derniere['version']), 'notes' => $derniere['notes'] ?? null];
    }

    /**
     * Met à jour vers $version (par défaut la dernière publiée). $simulerEchec fait échouer le contrôle après la bascule
     * pour essayer le retour arrière automatique.
     */
    public function mettreAJour(?string $version = null, bool $simulerEchec = false): array
    {
        $racine = $this->racineOuErreur();
        $de = Version::actuelle();
        $fiche = $this->depot->fiche($version);
        $vers = Version::normaliser($fiche['version']);
        if ($de && version_compare($vers, $de, '<')) {
            throw new RuntimeException("Ce site est en version $de : la version $vers est plus ancienne. Pour revenir en arrière : cms:mettre-a-jour --retour.");
        }
        if (! Version::nature($de, $vers)) {
            throw new RuntimeException("Ce site est déjà en version $de : rien à installer.");
        }
        if (filled($fiche['php'] ?? null) && version_compare(PHP_VERSION, (string) $fiche['php'], '<')) {
            throw new RuntimeException("La version $vers demande PHP {$fiche['php']} ou plus ; ce site tourne sous PHP ".PHP_VERSION.'.');
        }
        $operation = ['id' => date('YmdHis'), 'type' => 'mise-a-jour', 'de' => $de, 'vers' => $vers, 'debut' => now()->toIso8601String()];
        $ancienne = (string) readlink("$racine/current");
        $sauvegarde = null;
        $bascule = false;

        try {
            $this->noter("Mise à jour de $de vers $vers.");
            $dossier = $this->preparer($racine, $fiche, $vers);
            $sauvegarde = $this->sauvegarder($racine, "avant-$vers");

            $this->artisan("$racine/current", ['down', '--retry=15']);
            $migration = $this->artisan($dossier, ['migrate', '--force'], false);
            if (! $migration->successful()) {
                throw new RuntimeException('Migrations en échec : '.trim($migration->errorOutput() ?: $migration->output()));
            }
            $this->basculer($racine, "releases/$vers");
            $bascule = true;
            $this->artisan($dossier, ['up']);
            $this->noter("Site basculé sur $vers.");

            $this->controler($vers, $simulerEchec);
            $this->nettoyer($racine);
            $operation += ['resultat' => 'reussie', 'sauvegarde' => $sauvegarde];
            $this->noter("Mise à jour vers $vers réussie.");
        } catch (\Throwable $e) {
            $this->noter('Échec : '.$e->getMessage());
            $retour = $this->revenir($racine, $ancienne, $sauvegarde, $bascule || $sauvegarde !== null, $de);
            $operation += ['resultat' => $retour ? 'retour-arriere' : 'echec', 'erreur' => $e->getMessage(), 'sauvegarde' => $sauvegarde];
        }

        return $this->enregistrer($racine, $operation);
    }

    /**
     * Revient à la version précédente (celle d'avant la dernière mise à jour réussie). La base est remise aussi si sa
     * copie a moins de 7 jours et qu'aucun contenu n'a changé depuis ; sinon, seul le code revient.
     */
    public function revenirALaPrecedente(): array
    {
        $racine = $this->racineOuErreur();
        $actuelle = Version::actuelle();
        $derniere = collect(self::journal())->reverse()->first(fn ($o) => ($o['type'] ?? '') === 'mise-a-jour' && ($o['resultat'] ?? '') === 'reussie' && ($o['vers'] ?? '') === Version::normaliser($actuelle));
        if (! $derniere) {
            throw new RuntimeException("Aucune mise à jour réussie vers $actuelle dans le journal : pas de version précédente connue.");
        }
        $precedente = (string) $derniere['de'];
        if (! is_dir("$racine/releases/$precedente")) {
            throw new RuntimeException("La version $precedente n'est plus dans releases/.");
        }
        $avecBase = filled($derniere['sauvegarde'] ?? null) && is_file((string) $derniere['sauvegarde'])
            && now()->diffInDays($derniere['fin'] ?? $derniere['debut']) < 7 && ! $this->contenuChangeDepuis((string) ($derniere['fin'] ?? $derniere['debut']));
        $operation = ['id' => date('YmdHis'), 'type' => 'retour', 'de' => $actuelle, 'vers' => $precedente, 'debut' => now()->toIso8601String(), 'avec_base' => $avecBase];

        try {
            $this->noter("Retour de $actuelle à $precedente (".($avecBase ? 'code et base' : 'code seul, du contenu a changé ou la copie est trop ancienne').').');
            $this->artisan("$racine/current", ['down', '--retry=15']);
            $this->basculer($racine, "releases/$precedente");
            if ($avecBase) {
                $this->restaurerBase($racine, (string) $derniere['sauvegarde']);
            }
            $this->artisan("$racine/releases/$precedente", ['up']);
            $this->controler($precedente);
            $operation['resultat'] = 'reussie';
        } catch (\Throwable $e) {
            $this->noter('Échec : '.$e->getMessage());
            $operation += ['resultat' => 'echec', 'erreur' => $e->getMessage()];
        }

        return $this->enregistrer($racine, $operation);
    }

    /** Télécharge, vérifie et décompresse la version à côté du site en ligne ; relie shared/. */
    private function preparer(string $racine, array $fiche, string $vers): string
    {
        $dossier = "$racine/releases/$vers";
        if (realpath("$racine/current") === realpath($dossier)) {
            throw new RuntimeException("La version $vers est déjà celle servie.");
        }
        @mkdir("$racine/shared/telechargements", 0775, true);
        $archive = "$racine/shared/telechargements/appolo-cms-$vers.tar.gz";
        $this->noter('Téléchargement et contrôle de la signature…');
        $this->depot->telecharger($fiche, $archive);

        $tmp = "$dossier.tmp";
        $this->supprimer($tmp);
        $this->supprimer($dossier);
        mkdir($tmp, 0775, true);
        $tar = Process::timeout(600)->run(['tar', '-xzf', $archive, '-C', $tmp]);
        if (! $tar->successful()) {
            throw new RuntimeException('Décompression impossible : '.$tar->errorOutput());
        }
        if (trim((string) @file_get_contents("$tmp/VERSION")) !== $vers) {
            throw new RuntimeException('L\'archive ne contient pas la version annoncée.');
        }
        self::relier($tmp);
        rename($tmp, $dossier);
        @unlink($archive);
        // Caches de la nouvelle version (chemins, configuration, routes, vues), avant la bascule.
        $this->artisan($dossier, ['optimize']);
        $this->noter("Version $vers prête dans releases/$vers.");

        return $dossier;
    }

    /** Relie une version décompressée à shared/ : .env, storage, et le lien public/storage. */
    public static function relier(string $dossier): void
    {
        foreach (['.env' => '../../shared/.env', 'storage' => '../../shared/storage'] as $nom => $cible) {
            if (is_link("$dossier/$nom") || is_file("$dossier/$nom")) {
                unlink("$dossier/$nom");
            } elseif (is_dir("$dossier/$nom")) {
                Process::run(['rm', '-rf', "$dossier/$nom"]);
            }
            symlink($cible, "$dossier/$nom");
        }
        if (! file_exists("$dossier/public/storage")) {
            @unlink("$dossier/public/storage");
            symlink('../storage/app/public', "$dossier/public/storage");
        }
    }

    /** Copie cohérente de la base SQLite (VACUUM INTO), dans shared/sauvegardes/. */
    private function sauvegarder(string $racine, string $motif): string
    {
        @mkdir("$racine/shared/sauvegardes", 0775, true);
        $copie = "$racine/shared/sauvegardes/".date('Ymd-His')."-$motif.sqlite";
        DB::statement('VACUUM INTO ?', [$copie]);
        $this->noter('Base copiée : sauvegardes/'.basename($copie));

        return $copie;
    }

    private function restaurerBase(string $racine, string $copie): void
    {
        $base = (string) config('database.connections.sqlite.database');
        DB::disconnect();
        if (! copy($copie, "$base.retour") || ! rename("$base.retour", $base)) {
            throw new RuntimeException('Restauration de la base impossible.');
        }
        foreach (["$base-wal", "$base-shm"] as $fichier) {
            @unlink($fichier);
        }
        $this->noter('Base remise depuis sauvegardes/'.basename($copie).'.');
    }

    /** Bascule atomique du lien current (lien temporaire renommé par-dessus). */
    private function basculer(string $racine, string $cible): void
    {
        @unlink("$racine/current.tmp");
        symlink($cible, "$racine/current.tmp");
        if (! rename("$racine/current.tmp", "$racine/current")) {
            throw new RuntimeException('Bascule du lien current impossible.');
        }
    }

    /**
     * Contrôle après bascule : la route de santé doit annoncer la version attendue (PHP-FPM peut servir l'ancienne
     * quelques instants : cache des chemins), puis l'accueil, l'admin et une page par bloc utilisé répondent sans erreur.
     */
    private function controler(string $vers, bool $simulerEchec = false): void
    {
        $this->noter('Contrôle du site…');
        $limite = time() + max(5, (int) config('cms.distribution.attente_bascule'));
        do {
            $sante = rescue(fn () => $this->http()->get('/_cms/sante')->json(), null, false);
            if (($sante['version'] ?? null) === $vers) {
                break;
            }
            if (time() >= $limite) {
                throw new RuntimeException("Le site ne sert pas la version $vers (il répond : ".($sante['version'] ?? 'rien').').');
            }
            sleep(3);
        } while (true);
        if (! ($sante['ok'] ?? false)) {
            throw new RuntimeException('La route de santé signale un problème : '.json_encode($sante));
        }
        $adresses = array_unique(['/', '/admin/login', ...$this->pagesParBloc()]);
        foreach ($adresses as $adresse) {
            $statut = rescue(fn () => $this->http()->get($adresse)->status(), 0, false);
            if ($statut === 0 || $statut >= 500) {
                throw new RuntimeException("$adresse répond $statut.");
            }
        }
        // Scripts et feuilles de style de l'admin : sans eux, les formulaires partent sans Livewire.
        $page = (string) rescue(fn () => $this->http()->get('/admin/login')->body(), '', false);
        preg_match_all('#(?:src|href)="(/[^"]+\.(?:js|css)[^"]*)"#', $page, $m);
        foreach (array_unique(array_map('html_entity_decode', $m[1])) as $ressource) {
            $statut = rescue(fn () => $this->http()->get($ressource)->status(), 0, false);
            if ($statut !== 200) {
                throw new RuntimeException("Ressource de l'admin $ressource : réponse $statut.");
            }
        }
        if ($simulerEchec) {
            throw new RuntimeException('Échec simulé (--simuler-echec) : contrôle volontairement refusé.');
        }
        $this->noter(count($adresses).' adresses contrôlées.');
    }

    /** Une page publiée pour chaque type de bloc utilisé sur le site. */
    private function pagesParBloc(): array
    {
        $pages = [];
        $vus = [];
        foreach (Page::published()->orderBy('path')->get(['path', 'blocks']) as $page) {
            $types = array_diff(array_column((array) $page->blocks, 'type'), $vus);
            if ($types) {
                $pages[] = $page->path;
                $vus = array_merge($vus, $types);
            }
        }

        return $pages;
    }

    /** Client HTTP vers ce site même : par CMS_SANTE_URL, sinon l'adresse du site résolue sur la machine (127.0.0.1). */
    private function http(): PendingRequest
    {
        if (filled($base = config('cms.distribution.sante_url'))) {
            return Http::baseUrl($base)->timeout(20)->withoutRedirecting();
        }
        $url = (string) config('app.url');
        $hote = (string) parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT) ?: (str_starts_with($url, 'https') ? 443 : 80);

        return Http::baseUrl($url)->timeout(20)->withoutRedirecting()->withoutVerifying()
            ->withOptions(['curl' => [CURLOPT_RESOLVE => ["$hote:$port:127.0.0.1"]]]);
    }

    /** Après un échec : remet l'ancienne version et la copie de la base. Renvoie vrai si le site est revenu. */
    private function revenir(string $racine, string $ancienne, ?string $sauvegarde, bool $aToucher, string $de): bool
    {
        if (! $aToucher) {
            return false;
        }
        try {
            $this->noter("Retour arrière vers {$de}…");
            $this->artisan("$racine/$ancienne", ['down', '--retry=15'], false);
            $this->basculer($racine, $ancienne);
            if ($sauvegarde) {
                $this->restaurerBase($racine, $sauvegarde);
            }
            $this->artisan("$racine/$ancienne", ['up'], false);
            $this->controler($de);
            $this->noter("Retour arrière réussi : le site est de nouveau en $de.");

            return true;
        } catch (\Throwable $e) {
            $this->noter('Retour arrière en échec : '.$e->getMessage());

            return false;
        }
    }

    /** Garde les N dernières versions (jamais la servie) et autant de copies de la base. */
    private function nettoyer(string $racine): void
    {
        $garder = max(2, (int) config('cms.distribution.versions_gardees'));
        $servie = realpath("$racine/current");
        $versions = array_filter(glob("$racine/releases/*", GLOB_ONLYDIR) ?: [], fn ($d) => Version::normaliser(basename($d)) !== null);
        usort($versions, fn ($a, $b) => version_compare(basename($b), basename($a)));
        foreach (array_slice($versions, $garder) as $dossier) {
            if (realpath($dossier) !== $servie) {
                $this->supprimer($dossier);
                $this->noter('Ancienne version retirée : '.basename($dossier));
            }
        }
        $copies = glob("$racine/shared/sauvegardes/*.sqlite") ?: [];
        rsort($copies);
        foreach (array_slice($copies, $garder) as $copie) {
            @unlink($copie);
        }
    }

    private function contenuChangeDepuis(string $date): bool
    {
        foreach (['pages', 'guides', 'realisations', 'media', 'menus', 'settings', 'redirects', 'users'] as $table) {
            if (DB::table($table)->where('updated_at', '>', $date)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function artisan(string $dossier, array $arguments, bool $exiger = true): ProcessResult
    {
        $resultat = Process::path($dossier)->timeout(600)->run([PHP_BINARY, 'artisan', ...$arguments, '--no-interaction']);
        if ($exiger && ! $resultat->successful()) {
            throw new RuntimeException('artisan '.implode(' ', $arguments).' : '.trim($resultat->errorOutput() ?: $resultat->output()));
        }

        return $resultat;
    }

    private function supprimer(string $chemin): void
    {
        if (is_link($chemin) || is_file($chemin)) {
            @unlink($chemin);
        } elseif (is_dir($chemin)) {
            Process::run(['rm', '-rf', $chemin]);
        }
    }

    private function racineOuErreur(): string
    {
        return self::racine() ?? throw new RuntimeException('Ce site n\'est pas installé par archive (releases/, shared/, current) : il se met à jour par Composer.');
    }

    private function noter(string $ligne): void
    {
        $this->lignes[] = date('H:i:s').' '.$ligne;
        if ($this->sortie) {
            ($this->sortie)($ligne);
        }
    }

    private function enregistrer(string $racine, array $operation): array
    {
        $operation['fin'] = now()->toIso8601String();
        $operation['duree'] = (int) round(now()->diffInSeconds($operation['debut'], true));
        $operation['journal'] = $this->lignes;
        $journal = self::journal();
        $journal[] = $operation;
        file_put_contents("$racine/shared/mises-a-jour.json", json_encode(array_slice($journal, -50), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $operation;
    }
}
