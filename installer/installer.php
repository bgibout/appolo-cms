<?php

/**
 * Installateur d'APPOLO CMS (autonome : n'a besoin que de PHP 8.4).
 *
 * En ligne de commande, avec l'utilisateur du site, dans le dossier du site CloudPanel :
 *
 *   php8.4 installer.php --url=https://www.exemple.fr --email=admin@exemple.fr [--nom-site="Exemple"]
 *                        [--dossier=.] [--version=1.2.3] [--paquet=site.cmspack.zip] [--source=URL|dossier]
 *                        [--ip=51.210.129.130]   (refuse d'installer si le domaine ne pointe pas sur cette adresse)
 *
 * Dans le navigateur : déposer ce fichier dans {dossier du site}/current/public/ (le « Root Directory » CloudPanel
 * pointe déjà sur current/public), puis ouvrir https://domaine/installer.php. Un code, écrit dans le dossier du site
 * hors de la racine web, prouve que l'on a la main sur le serveur. L'assistant fait le même travail que la ligne de
 * commande, puis s'efface.
 *
 * Ce qu'il fait : vérifier les prérequis, télécharger la dernière version publiée et contrôler sa signature Ed25519
 * et son empreinte, la décompresser dans releases/x.y.z, préparer shared/ (.env, storage, base SQLite), relier
 * current, migrer, créer l'administrateur (lien pour choisir son mot de passe), importer un paquet de site s'il y en a
 * un, puis dire ce qui reste à régler dans CloudPanel. Il refuse de tourner si un site est déjà installé.
 */

const CMS_CLE_PUBLIQUE = 'uV12c/kpCSXnm/D/QJ31i9qWGYW4dNa34ZZNcb//apI=';
const CMS_SOURCE = 'https://api.github.com/repos/bgibout/appolo-cms/releases';
const CMS_PHP_MINIMUM = '8.4.0';
const CMS_EXTENSIONS = ['pdo_sqlite', 'intl', 'zip', 'sodium', 'mbstring', 'fileinfo', 'zlib', 'phar'];

final class Installateur
{
    /** @var list<string> */
    public array $journal = [];

    /** @var callable|null */
    public $sortie = null;

    public function __construct(public string $dossier, public string $source = CMS_SOURCE) {}

    /** @return list<array{0: string, 1: bool, 2: string}> [prérequis, satisfait, détail] */
    public function prerequis(): array
    {
        $l = [['PHP '.CMS_PHP_MINIMUM.' ou plus', version_compare(PHP_VERSION, CMS_PHP_MINIMUM, '>='), PHP_VERSION]];
        foreach (CMS_EXTENSIONS as $ext) {
            $l[] = ["Extension $ext", extension_loaded($ext), extension_loaded($ext) ? 'présente' : 'absente'];
        }
        $images = extension_loaded('gd') || extension_loaded('imagick');
        $l[] = ['Extension gd ou imagick', $images, $images ? 'présente' : 'absente'];
        $l[] = ['Dossier du site inscriptible', is_dir($this->dossier) && is_writable($this->dossier), $this->dossier];
        $libre = @disk_free_space($this->dossier);
        $l[] = ['Place disponible (300 Mo)', $libre === false || $libre > 300 * 1024 * 1024, $libre === false ? 'inconnue' : round($libre / 1048576).' Mo'];
        $l[] = ['Aucun site déjà installé', ! $this->dejaInstalle(), $this->dejaInstalle() ? 'shared/.installe existe' : 'dossier libre'];

        return $l;
    }

    /**
     * Le domaine pointe-t-il sur cette machine ? La console (lot L7) ne lance une installation qu'à cette condition :
     * elle passe l'adresse IP de la machine cible (--ip).
     *
     * @return array{0: bool, 1: string}
     */
    public static function dnsPointe(string $url, string $ip): array
    {
        $hote = (string) parse_url($url, PHP_URL_HOST);
        $adresses = $hote !== '' ? (gethostbynamel($hote) ?: []) : [];

        return [in_array($ip, $adresses, true), $hote.' → '.($adresses ? implode(', ', $adresses) : 'aucune adresse')];
    }

    public function dejaInstalle(): bool
    {
        // Marque posée à la fin d'une installation réussie : une installation interrompue peut être relancée.
        return file_exists($this->dossier.'/shared/.installe');
    }

    /**
     * @param  array{url: string, email: string, nom_site?: ?string, version?: ?string, paquet?: ?string}  $p
     * @return array{version: string, lien_admin: ?string, reste: list<string>}
     */
    public function installer(array $p): array
    {
        @set_time_limit(0);
        foreach ($this->prerequis() as [$quoi, $ok, $detail]) {
            if (! $ok) {
                throw new RuntimeException("Prérequis non satisfait : $quoi ($detail).");
            }
        }
        $url = rtrim(trim($p['url']), '/');
        if (! preg_match('#^https?://[a-z0-9.-]+(:\d+)?$#i', $url)) {
            throw new RuntimeException("Adresse du site invalide : $url (attendu : https://www.exemple.fr).");
        }
        if (! empty($p['ip'])) {
            [$pointe, $detail] = self::dnsPointe($url, (string) $p['ip']);
            if (! $pointe) {
                throw new RuntimeException("Le DNS ne pointe pas encore sur cette machine ({$p['ip']}) : $detail.");
            }
            $this->noter("DNS vérifié : $detail.");
        }
        if (! filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresse e-mail de l\'administrateur invalide.');
        }

        $fiche = $this->fiche($p['version'] ?? null);
        $version = $fiche['version'];
        $this->noter("Version $version.");
        $shared = $this->dossier.'/shared';
        foreach (['', '/storage/app/public', '/storage/app/private', '/storage/framework/cache/data', '/storage/framework/sessions', '/storage/framework/views', '/storage/logs', '/database', '/sauvegardes', '/telechargements'] as $d) {
            is_dir($shared.$d) || mkdir($shared.$d, 0775, true);
        }

        $archive = "$shared/telechargements/appolo-cms-$version.tar.gz";
        $this->noter('Téléchargement de l\'archive…');
        $this->telecharger($fiche['archive'], $archive);
        if (! hash_equals($fiche['sha256'], hash_file('sha256', $archive))) {
            throw new RuntimeException('Empreinte de l\'archive différente de la fiche signée : archive refusée.');
        }
        $this->noter('Signature et empreinte vérifiées.');

        $release = $this->dossier."/releases/$version";
        $this->extraire($archive, $release);
        @unlink($archive);
        if (trim((string) @file_get_contents("$release/VERSION")) !== $version) {
            throw new RuntimeException('L\'archive ne contient pas la version annoncée.');
        }
        $this->ecrireEnv("$release/.env.example", "$shared/.env", $url, (string) ($p['nom_site'] ?? ''));
        touch("$shared/database/database.sqlite");
        $this->relier($release);
        $this->lierCurrent("releases/$version");
        $this->noter("Version $version en place : current → releases/$version.");

        $sortie = $this->artisan($release, [
            ['migrate', ['--force' => true]],
            ['db:seed', ['--force' => true]],
            ['cms:administrateur', ['email' => $p['email']]],
            ...(! empty($p['paquet']) ? [['cms:importer', ['fichier' => $p['paquet'], '--mode' => 'installation', '--oui' => true]]] : []),
            // Toujours en dernier : config:cache recrée une application dans ce processus ; une commande lancée
            // après écrirait par une seconde connexion SQLite (« database is locked », import à moitié fait).
            ['optimize', []],
        ], trim((string) ($p['nom_site'] ?? '')));
        preg_match('#https?://\S+/(reset-password|password-reset)/\S+#', $sortie, $m);
        file_put_contents($this->dossier.'/shared/.installe', $version.' '.date('c')."\n");
        if (! empty($p['paquet'])) {
            $this->noter('Paquet de site importé.');
        }
        $racine = $this->dossier.'/current/public';

        return ['version' => $version, 'lien_admin' => $m[0] ?? null, 'reste' => [
            "CloudPanel › Site › Paramètres : « Root Directory » sur current/public (chemin complet : $racine).",
            'CloudPanel › Site › Vhost : remplacer $document_root par $realpath_root dans la ligne SCRIPT_FILENAME (bascule nette à chaque mise à jour).',
            'CloudPanel › Site › Tâches cron : * * * * * '.$this->phpCli().' '.$this->dossier.'/current/artisan schedule:run >> /dev/null 2>&1',
            'CloudPanel › Site › SSL/TLS : certificat Let\'s Encrypt, une fois le DNS pointé sur ce serveur.',
            'E-mails : régler MAIL_* dans '.$shared.'/.env (par défaut, ils vont dans le journal).',
        ]];
    }

    /** Fiche signée de la version demandée (ou de la dernière publiée). */
    public function fiche(?string $version = null): array
    {
        $fiches = [];
        if (! preg_match('#^https?://#', $this->source)) {
            foreach (glob(rtrim($this->source, '/').'/appolo-cms-*.json') ?: [] as $json) {
                $f = json_decode((string) file_get_contents($json), true);
                if (is_array($f)) {
                    $fiches[] = $f + ['archive' => dirname($json).'/'.basename($json, '.json').'.tar.gz'];
                }
            }
        } else {
            foreach ((array) json_decode($this->get($this->source), true) as $release) {
                if (! empty($release['draft']) || ! empty($release['prerelease'])) {
                    continue;
                }
                $nom = 'appolo-cms-'.ltrim((string) ($release['tag_name'] ?? ''), 'v');
                $assets = array_column((array) ($release['assets'] ?? []), 'browser_download_url', 'name');
                if (isset($assets["$nom.json"], $assets["$nom.tar.gz"])) {
                    $f = json_decode($this->get($assets["$nom.json"]), true);
                    if (is_array($f)) {
                        $fiches[] = $f + ['archive' => $assets["$nom.tar.gz"]];
                    }
                }
            }
        }
        $fiches = array_values(array_filter($fiches, fn ($f) => preg_match('/^\d+\.\d+\.\d+$/', (string) ($f['version'] ?? ''))
            && ($version === null || $f['version'] === ltrim($version, 'v'))));
        usort($fiches, fn ($a, $b) => version_compare($b['version'], $a['version']));
        $fiche = $fiches[0] ?? throw new RuntimeException($version ? "Version $version introuvable." : 'Aucune version publiée.');

        $sig = base64_decode((string) ($fiche['signature'] ?? ''), true);
        $ok = $sig !== false && strlen($sig) === SODIUM_CRYPTO_SIGN_BYTES && preg_match('/^[a-f0-9]{64}$/', (string) ($fiche['sha256'] ?? ''))
            && sodium_crypto_sign_verify_detached($sig, "appolo-cms\n{$fiche['version']}\n{$fiche['sha256']}", base64_decode(CMS_CLE_PUBLIQUE));
        if (! $ok) {
            throw new RuntimeException("Signature de la version {$fiche['version']} invalide : installation refusée.");
        }
        if (! empty($fiche['php']) && version_compare(PHP_VERSION, $fiche['php'], '<')) {
            throw new RuntimeException("La version {$fiche['version']} demande PHP {$fiche['php']} ou plus.");
        }

        return $fiche;
    }

    private function extraire(string $archive, string $release): void
    {
        $tmp = "$release.tmp";
        $this->supprimer($tmp);
        $this->supprimer($release);
        mkdir($tmp, 0775, true);
        $this->noter('Décompression…');
        if (function_exists('proc_open') && trim((string) @shell_exec('command -v tar')) !== '') {
            exec('tar -xzf '.escapeshellarg($archive).' -C '.escapeshellarg($tmp).' 2>&1', $sortie, $code);
            if ($code !== 0) {
                throw new RuntimeException('Décompression impossible : '.implode(' ', $sortie));
            }
        } else {
            $tar = preg_replace('/\.gz$/', '', $archive);
            @unlink($tar);
            (new PharData($archive))->decompress();
            (new PharData($tar))->extractTo($tmp, null, true);
            @unlink($tar);
        }
        rename($tmp, $release);
    }

    private function ecrireEnv(string $modele, string $env, string $url, string $nomSite): void
    {
        $valeurs = [
            'APP_NAME' => '"'.str_replace('"', '', $nomSite !== '' ? $nomSite : 'APPOLO CMS').'"',
            'APP_ENV' => 'production',
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_DEBUG' => 'false',
            'APP_URL' => $url,
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => $this->dossier.'/shared/database/database.sqlite',
            'LOG_STACK' => 'daily',
            'LOG_LEVEL' => 'warning',
            'MAIL_MAILER' => 'log',
            'MAIL_FROM_ADDRESS' => '"site@'.preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)).'"',
            'SESSION_SECURE_COOKIE' => str_starts_with($url, 'https://') ? 'true' : 'false',
            'CANONICAL_HOST' => (string) parse_url($url, PHP_URL_HOST),
        ];
        $lignes = [];
        foreach (file($modele, FILE_IGNORE_NEW_LINES) ?: [] as $ligne) {
            if (preg_match('/^#?\s*([A-Z0-9_]+)=/', $ligne, $m) && array_key_exists($m[1], $valeurs)) {
                $lignes[] = $m[1].'='.$valeurs[$m[1]];
                unset($valeurs[$m[1]]);
            } else {
                $lignes[] = $ligne;
            }
        }
        foreach ($valeurs as $cle => $valeur) {
            $lignes[] = "$cle=$valeur";
        }
        file_put_contents($env, "# Écrit par l'installateur d'APPOLO CMS le ".date('d/m/Y H:i')." : propre à ce site, jamais dans un dépôt.\n".implode("\n", $lignes)."\n");
        chmod($env, 0600);
    }

    /** Relie une version à shared/ : .env, storage, et public/storage (même règle que l'agent de mise à jour). */
    private function relier(string $release): void
    {
        foreach (['.env' => '../../shared/.env', 'storage' => '../../shared/storage'] as $nom => $cible) {
            $this->supprimer("$release/$nom");
            symlink($cible, "$release/$nom");
        }
        if (! file_exists("$release/public/storage")) {
            @unlink("$release/public/storage");
            symlink('../storage/app/public', "$release/public/storage");
        }
    }

    /** current → releases/x.y.z ; un dossier current posé pour l'assistant web est mis de côté puis effacé. */
    private function lierCurrent(string $cible): void
    {
        $current = $this->dossier.'/current';
        if (is_dir($current) && ! is_link($current)) {
            rename($current, $current.'.installateur');
        }
        @unlink("$current.tmp");
        symlink($cible, "$current.tmp");
        rename("$current.tmp", $current);
    }

    /** Lance des commandes artisan dans la version installée, dans ce processus (aucun exec nécessaire). */
    private function artisan(string $release, array $commandes, string $nomSite = ''): string
    {
        $tout = '';
        $code = function () use ($release, $commandes, $nomSite, &$tout) {
            chdir($release);
            require $release.'/vendor/autoload.php';
            $app = require $release.'/bootstrap/app.php';
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();
            foreach ($commandes as [$commande, $arguments]) {
                $this->noter("artisan $commande");
                $sortie = new Symfony\Component\Console\Output\BufferedOutput;
                $statut = $kernel->call($commande, $arguments, $sortie);
                $texte = $sortie->fetch();
                $tout .= $texte;
                if ($statut !== 0) {
                    throw new RuntimeException("artisan $commande a échoué : ".trim($texte));
                }
            }
            // Nom du site (en-têtes, admin, e-mails) : réglage du CMS, sauf si un paquet importé l'a déjà donné.
            if ($nomSite !== '' && ! Appolo\Cms\Models\Setting::query()->where('key', 'nom_site')->exists()) {
                Appolo\Cms\Models\Setting::put(['nom_site' => $nomSite]);
                $this->noter("Nom du site : $nomSite.");
            }
        };
        $code();

        return $tout;
    }

    private function telecharger(string $source, string $cible): void
    {
        if (! preg_match('#^https?://#', $source)) {
            copy($source, $cible) || throw new RuntimeException('Copie de l\'archive impossible.');

            return;
        }
        $f = fopen($cible, 'w');
        $c = curl_init($source);
        curl_setopt_array($c, [CURLOPT_FILE => $f, CURLOPT_FOLLOWLOCATION => true, CURLOPT_FAILONERROR => true, CURLOPT_TIMEOUT => 900, CURLOPT_USERAGENT => 'appolo-cms-installateur']);
        $ok = curl_exec($c);
        $erreur = curl_error($c);
        fclose($f);
        if (! $ok) {
            throw new RuntimeException("Téléchargement impossible : $erreur");
        }
    }

    private function get(string $url): string
    {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_FAILONERROR => true, CURLOPT_TIMEOUT => 60,
            CURLOPT_USERAGENT => 'appolo-cms-installateur', CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json, application/json']]);
        $corps = curl_exec($c);
        if ($corps === false) {
            throw new RuntimeException("Lecture impossible de $url : ".curl_error($c));
        }

        return (string) $corps;
    }

    public function phpCli(): string
    {
        $v = PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
        foreach ([PHP_SAPI === 'cli' ? PHP_BINARY : null, "/usr/bin/php$v", PHP_BINDIR.'/php'] as $chemin) {
            if ($chemin && is_executable($chemin)) {
                return $chemin;
            }
        }

        return "php$v";
    }

    private function supprimer(string $chemin): void
    {
        if (is_link($chemin) || is_file($chemin)) {
            @unlink($chemin);
        } elseif (is_dir($chemin)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($chemin, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) {
                $f->isDir() && ! $f->isLink() ? rmdir($f->getPathname()) : unlink($f->getPathname());
            }
            rmdir($chemin);
        }
    }

    public function noter(string $ligne): void
    {
        $this->journal[] = $ligne;
        if ($this->sortie) {
            ($this->sortie)($ligne);
        }
    }
}

// ─── Ligne de commande ────────────────────────────────────────────────────────────────────────────────────────
if (PHP_SAPI === 'cli') {
    // Inclus par un autre script (tests) : seule la classe sert.
    if (realpath($_SERVER['argv'][0] ?? '') !== __FILE__) {
        return;
    }
    $o = getopt('', ['url:', 'email:', 'nom-site:', 'dossier:', 'version:', 'paquet:', 'source:', 'ip:', 'prerequis']);
    $dossier = realpath($o['dossier'] ?? getcwd()) ?: ($o['dossier'] ?? getcwd());
    $i = new Installateur($dossier, $o['source'] ?? CMS_SOURCE);
    $i->sortie = fn (string $l) => fwrite(STDOUT, "  $l\n");
    fwrite(STDOUT, "APPOLO CMS · installation dans $dossier\n\nPrérequis\n");
    $manque = false;
    foreach ($i->prerequis() as [$quoi, $ok, $detail]) {
        fwrite(STDOUT, sprintf("  %s %-32s %s\n", $ok ? '✓' : '✗', $quoi, $detail));
        $manque = $manque || ! $ok;
    }
    if (isset($o['prerequis']) || $manque) {
        exit($manque ? 1 : 0);
    }
    if (empty($o['url']) || empty($o['email'])) {
        fwrite(STDERR, "\nUsage : php installer.php --url=https://www.exemple.fr --email=admin@exemple.fr [--nom-site=…] [--dossier=…] [--version=…] [--paquet=…]\n");
        exit(2);
    }
    try {
        fwrite(STDOUT, "\nInstallation\n");
        $r = $i->installer(['url' => $o['url'], 'email' => $o['email'], 'nom_site' => $o['nom-site'] ?? null, 'version' => $o['version'] ?? null, 'ip' => $o['ip'] ?? null,
            'paquet' => isset($o['paquet']) ? (realpath($o['paquet']) ?: $o['paquet']) : null]);
    } catch (Throwable $e) {
        fwrite(STDERR, "\nÉchec : ".$e->getMessage()."\n");
        exit(1);
    }
    fwrite(STDOUT, "\nAPPOLO CMS {$r['version']} est installé.\n");
    fwrite(STDOUT, 'Administrateur : choisir le mot de passe sur '.($r['lien_admin'] ?? '(lien introuvable, lancer php artisan cms:administrateur)')."\n\nReste à faire :\n");
    foreach ($r['reste'] as $etape) {
        fwrite(STDOUT, "  - $etape\n");
    }
    exit(0);
}

// ─── Assistant dans le navigateur ─────────────────────────────────────────────────────────────────────────────
// Déposé dans {dossier}/current/public/ : le dossier du site est deux niveaux au-dessus.
$dossier = dirname(__DIR__, 2);
$i = new Installateur($dossier);
$fichierCode = $dossier.'/INSTALLATION-CODE.txt';
session_start();
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
$h = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES);
$etape = $_POST['etape'] ?? 'prerequis';
$erreur = null;
$resultat = null;

if ($i->dejaInstalle()) {
    $etape = 'deja';
} else {
    if (! is_file($fichierCode)) {
        file_put_contents($fichierCode, strtoupper(bin2hex(random_bytes(4)))."\n");
        @chmod($fichierCode, 0600);
    }
    $code = trim((string) file_get_contents($fichierCode));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (! hash_equals($_SESSION['jeton'] ?? '', (string) ($_POST['jeton'] ?? ''))) {
            $erreur = 'Session expirée : recommencez.';
            $etape = 'prerequis';
        } elseif (! hash_equals($code, strtoupper(trim((string) ($_POST['code'] ?? $_SESSION['code'] ?? ''))))) {
            $erreur = 'Code d\'installation incorrect.';
            $etape = 'prerequis';
        } else {
            $_SESSION['code'] = $code;
            foreach (['url', 'nom_site', 'email'] as $champ) {
                if (isset($_POST[$champ])) {
                    $_SESSION[$champ] = trim((string) $_POST[$champ]);
                }
            }
            if ($etape === 'installer') {
                try {
                    $paquet = null;
                    if (! empty($_FILES['paquet']['tmp_name']) && is_uploaded_file($_FILES['paquet']['tmp_name'])) {
                        $paquet = $dossier.'/shared-paquet-'.bin2hex(random_bytes(4)).'.cmspack.zip';
                        move_uploaded_file($_FILES['paquet']['tmp_name'], $paquet);
                    }
                    $resultat = $i->installer(['url' => $_SESSION['url'] ?? '', 'email' => $_SESSION['email'] ?? '', 'nom_site' => $_SESSION['nom_site'] ?? null, 'paquet' => $paquet]);
                    $paquet && @unlink($paquet);
                    @unlink($fichierCode);
                    $etape = 'fini';
                    session_destroy();
                    // L'installateur s'efface, avec le dossier current d'origine mis de côté.
                    register_shutdown_function(function () use ($dossier) {
                        @unlink(__FILE__);
                        if (is_dir($dossier.'/current.installateur')) {
                            exec('rm -rf '.escapeshellarg($dossier.'/current.installateur'));
                        }
                    });
                } catch (Throwable $e) {
                    $erreur = $e->getMessage();
                    $etape = 'contenu';
                }
            }
        }
    }
}
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
$jeton = $_SESSION['jeton'] ?? '';
$hote = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http').'://'.($_SERVER['HTTP_HOST'] ?? 'localhost');
$etapes = ['prerequis' => '1. Prérequis', 'domaine' => '2. Domaine', 'administrateur' => '3. Administrateur', 'contenu' => '4. Contenu'];
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Installation d'APPOLO CMS</title>
<style>
:root{--fond:#f6f7f9;--carte:#fff;--texte:#16202e;--doux:#5b6675;--trait:#dfe3e8;--marque:#1f5fbf;--ok:#1d7a46;--ko:#b42318}
@media (prefers-color-scheme:dark){:root{--fond:#11151b;--carte:#1a2029;--texte:#e8ecf1;--doux:#9aa5b3;--trait:#2c3440;--marque:#6ea2f0;--ok:#5cc88a;--ko:#f08a80}}
*{box-sizing:border-box}body{margin:0;background:var(--fond);color:var(--texte);font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}
main{max-width:640px;margin:0 auto;padding:32px 16px}h1{font-size:1.5rem;margin:0 0 4px}p.doux,.doux{color:var(--doux)}
nav{display:flex;flex-wrap:wrap;gap:8px;margin:20px 0}nav span{font-size:.85rem;padding:4px 10px;border-radius:99px;border:1px solid var(--trait);color:var(--doux)}nav span.actif{border-color:var(--marque);color:var(--marque);font-weight:600}
.carte{background:var(--carte);border:1px solid var(--trait);border-radius:12px;padding:20px}label{display:block;font-weight:600;margin:14px 0 4px}
input{width:100%;padding:10px 12px;border:1px solid var(--trait);border-radius:8px;background:var(--fond);color:var(--texte);font:inherit}
button{margin-top:18px;background:var(--marque);color:#fff;border:0;border-radius:8px;padding:10px 18px;font:inherit;font-weight:600;cursor:pointer}
ul{padding-left:20px}li.ok::marker{color:var(--ok)}li.ko{color:var(--ko)}.erreur{color:var(--ko);font-weight:600}code{font-size:.85em;word-break:break-all}
</style></head><body><main>
<h1>Installation d'APPOLO CMS</h1><p class="doux"><?= $h($dossier) ?></p>
<?php if ($etape !== 'deja' && $etape !== 'fini'): ?><nav><?php foreach ($etapes as $cle => $nom): ?><span class="<?= $cle === $etape ? 'actif' : '' ?>"><?= $h($nom) ?></span><?php endforeach ?></nav><?php endif ?>
<div class="carte">
<?php if ($erreur): ?><p class="erreur"><?= $h($erreur) ?></p><?php endif ?>
<?php if ($etape === 'deja'): ?>
  <p>Un site est déjà installé dans ce dossier : l'installateur ne fait rien. Supprimez ce fichier.</p>
<?php elseif ($etape === 'fini'): ?>
  <p><b>APPOLO CMS <?= $h($resultat['version']) ?> est installé.</b> Ce fichier s'est effacé.</p>
  <?php if ($resultat['lien_admin']): ?><p>Choisissez le mot de passe de l'administrateur : <a href="<?= $h($resultat['lien_admin']) ?>">définir le mot de passe</a> (lien valable une heure).</p><?php endif ?>
  <p><b>Reste à faire</b></p><ul><?php foreach ($resultat['reste'] as $r): ?><li><?= $h($r) ?></li><?php endforeach ?></ul>
<?php elseif ($etape === 'prerequis'): ?>
  <?php $manque = false; ?><ul><?php foreach ($i->prerequis() as [$quoi, $ok, $detail]): $manque = $manque || ! $ok; ?><li class="<?= $ok ? 'ok' : 'ko' ?>"><?= $h($quoi) ?> · <span class="doux"><?= $h($detail) ?></span></li><?php endforeach ?></ul>
  <?php if (! $manque): ?><form method="post"><input type="hidden" name="jeton" value="<?= $h($jeton) ?>"><input type="hidden" name="etape" value="domaine">
    <label for="code">Code d'installation</label><input id="code" name="code" required autocomplete="off" placeholder="8 caractères">
    <p class="doux">Il est dans le fichier <code>INSTALLATION-CODE.txt</code> du dossier du site (hors de la racine web), lisible par SSH ou le gestionnaire de fichiers de CloudPanel.</p>
    <button>Continuer</button></form><?php else: ?><p class="erreur">Corrigez les prérequis, puis rechargez la page.</p><?php endif ?>
<?php elseif ($etape === 'domaine'): ?>
  <form method="post"><input type="hidden" name="jeton" value="<?= $h($jeton) ?>"><input type="hidden" name="etape" value="administrateur">
    <label for="url">Adresse du site</label><input id="url" name="url" required value="<?= $h($_SESSION['url'] ?? $hote) ?>">
    <label for="nom_site">Nom du site</label><input id="nom_site" name="nom_site" value="<?= $h($_SESSION['nom_site'] ?? '') ?>">
    <button>Continuer</button></form>
<?php elseif ($etape === 'administrateur'): ?>
  <form method="post"><input type="hidden" name="jeton" value="<?= $h($jeton) ?>"><input type="hidden" name="etape" value="contenu">
    <label for="email">E-mail de l'administrateur</label><input id="email" name="email" type="email" required value="<?= $h($_SESSION['email'] ?? '') ?>">
    <p class="doux">Un lien lui permettra de choisir son mot de passe.</p><button>Continuer</button></form>
<?php elseif ($etape === 'contenu'): ?>
  <form method="post" enctype="multipart/form-data"><input type="hidden" name="jeton" value="<?= $h($jeton) ?>"><input type="hidden" name="etape" value="installer">
    <label for="paquet">Paquet de site (facultatif)</label><input id="paquet" name="paquet" type="file" accept=".zip">
    <p class="doux">Un fichier .cmspack.zip exporté d'un autre site ou d'une maquette locale. Sans paquet, le site démarre vide.</p>
    <button>Installer</button></form>
<?php endif ?>
</div></main></body></html>
