<?php

namespace Tests\Feature;

use Appolo\Cms\Distribution\Depot;
use Appolo\Cms\Distribution\Signature;
use Appolo\Cms\Distribution\Version;
use Appolo\Cms\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class DistributionTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    private string $clePrivee;

    protected function setUp(): void
    {
        parent::setUp();
        $paire = sodium_crypto_sign_keypair();
        $this->clePrivee = base64_encode(sodium_crypto_sign_secretkey($paire));
        config(['cms.distribution.cle_publique_test' => base64_encode(sodium_crypto_sign_publickey($paire))]);
        $this->dossier = sys_get_temp_dir().'/cms-versions-'.uniqid();
        mkdir($this->dossier);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dossier.'/*') ?: []);
        @rmdir($this->dossier);
        parent::tearDown();
    }

    /** Publie une version d'essai dans le dossier : archive et fiche signée. */
    private function publier(string $version, ?string $cle = null, string $contenu = 'archive'): array
    {
        file_put_contents("$this->dossier/appolo-cms-$version.tar.gz", "$contenu $version");
        $sha = hash_file('sha256', "$this->dossier/appolo-cms-$version.tar.gz");
        $fiche = ['version' => $version, 'sha256' => $sha, 'signature' => Signature::signer($version, $sha, $cle ?? $this->clePrivee), 'php' => '8.4'];
        file_put_contents("$this->dossier/appolo-cms-$version.json", json_encode($fiche));

        return $fiche;
    }

    public function test_signature_et_empreinte_controlees(): void
    {
        $fiche = $this->publier('1.2.0');
        $this->assertTrue(Signature::valide('1.2.0', $fiche['sha256'], $fiche['signature']));
        $this->assertFalse(Signature::valide('1.2.1', $fiche['sha256'], $fiche['signature']), 'la signature engage la version');
        $this->assertFalse(Signature::valide('1.2.0', str_repeat('a', 64), $fiche['signature']), 'et l\'empreinte');

        $depot = new Depot($this->dossier);
        $copie = $this->dossier.'/telechargee.tar.gz';
        $depot->telecharger($depot->fiche('1.2.0'), $copie);
        $this->assertFileExists($copie);
        unlink($copie);

        // Archive remplacée après signature : refusée.
        file_put_contents("$this->dossier/appolo-cms-1.2.0.tar.gz", 'piégée');
        $this->expectExceptionMessage('Empreinte de l\'archive différente');
        $depot->telecharger($depot->fiche('1.2.0'), $copie);
    }

    public function test_version_signee_par_une_autre_cle_refusee(): void
    {
        $intrus = base64_encode(sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair()));
        $this->publier('2.0.0', $intrus);
        $depot = new Depot($this->dossier);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Signature de la version 2.0.0 invalide');
        $depot->telecharger($depot->fiche('2.0.0'), $this->dossier.'/x.tar.gz');
    }

    public function test_versions_triees_et_nature_de_la_mise_a_jour(): void
    {
        foreach (['1.9.0', '1.10.0', '1.10.1'] as $v) {
            $this->publier($v);
        }
        $this->assertSame(['1.10.1', '1.10.0', '1.9.0'], array_column((new Depot($this->dossier))->versions(), 'version'), 'tri par version, pas alphabétique');
        $this->assertSame('correctif', Version::nature('1.10.0', '1.10.1'));
        $this->assertSame('mineure', Version::nature('1.9.0', '1.10.0'));
        $this->assertSame('majeure', Version::nature('1.10.1', '2.0.0'));
        $this->assertNull(Version::nature('1.10.1', '1.10.0'), 'jamais vers une version plus ancienne');
        $this->assertSame('majeure', Version::nature('dev-main', '1.0.0'));
    }

    public function test_source_github_releases(): void
    {
        $fiche = $this->publier('1.3.0');
        Http::fake([
            'api.github.com/*' => Http::response([
                ['tag_name' => 'v1.4.0-rc1', 'prerelease' => true, 'assets' => []],
                ['tag_name' => 'v1.3.0', 'draft' => false, 'prerelease' => false, 'body' => 'Notes de la 1.3.0', 'assets' => [
                    ['name' => 'appolo-cms-1.3.0.json', 'browser_download_url' => 'https://github.com/x/appolo-cms-1.3.0.json'],
                    ['name' => 'appolo-cms-1.3.0.tar.gz', 'browser_download_url' => 'https://github.com/x/appolo-cms-1.3.0.tar.gz'],
                ]],
            ]),
            'github.com/x/appolo-cms-1.3.0.json' => Http::response($fiche),
        ]);
        $versions = (new Depot('https://api.github.com/repos/bgibout/appolo-cms/releases'))->versions();
        $this->assertCount(1, $versions, 'les préversions sont écartées');
        $this->assertSame('https://github.com/x/appolo-cms-1.3.0.tar.gz', $versions[0]['archive']);
        $this->assertSame('Notes de la 1.3.0', $versions[0]['notes']);
    }

    public function test_route_de_sante_et_commande_sur_une_installation_composer(): void
    {
        $this->get('/_cms/sante')->assertOk()->assertJson(['ok' => true])->assertJsonStructure(['version', 'php', 'chemin_reel']);
        // La santé n'est jamais redirigée vers l'hôte canonique (l'agent l'interroge par 127.0.0.1).
        config(['cms.canonical_host' => 'www.exemple.fr']);
        $this->get('http://127.0.0.1/_cms/sante')->assertOk();
        $this->get('http://127.0.0.1/')->assertRedirect('https://www.exemple.fr/');

        $this->publier('9.0.0');
        config(['cms.distribution.source' => $this->dossier]);
        $this->artisan('cms:mettre-a-jour', ['--verifier' => true])->expectsOutputToContain('dernière publiée : 9.0.0')->assertSuccessful();
        $this->artisan('cms:mettre-a-jour', ['--oui' => true])->expectsOutputToContain('Installation par Composer')->assertFailed();
    }

    public function test_administrateur_cree_avec_lien_pour_le_mot_de_passe(): void
    {
        $this->artisan('cms:administrateur', ['email' => 'Bernard@Appolo.fr', '--nom' => 'Bernard'])
            ->expectsOutputToContain('Administrateur créé')->expectsOutputToContain('/admin/password-reset/reset?')->assertSuccessful();
        $user = User::where('email', 'bernard@appolo.fr')->first();
        $this->assertTrue($user->isAdmin());
        $this->artisan('cms:administrateur', ['email' => 'pas-un-email'])->assertFailed();
    }

    public function test_installateur_autonome(): void
    {
        require_once base_path('../installer/installer.php');
        $this->assertSame(trim((string) file_get_contents(base_path('../packages/cms/resources/distribution/cle-publique.txt'))),
            \CMS_CLE_PUBLIQUE, 'l\'installateur porte la clé publique du paquet');
        // config:cache recrée l'application dans le processus de l'installateur : rien ne doit écrire en base après
        // (import du paquet du 30/11/2026 sur IrisPlay arrêté à mi-chemin, « database is locked »).
        preg_match_all("#\\['(migrate|db:seed|optimize|cms:administrateur|cms:importer)'#", (string) file_get_contents(base_path('../installer/installer.php')), $m);
        $this->assertSame(['migrate', 'db:seed', 'cms:administrateur', 'cms:importer', 'optimize'], $m[1], 'optimize en dernier');

        $i = new \Installateur($this->dossier, $this->dossier);
        $prerequis = collect($i->prerequis())->keyBy(0);
        $this->assertTrue($prerequis['Extension sodium'][1]);
        $this->assertTrue($prerequis['Aucun site déjà installé'][1]);
        touch($this->dossier.'/x');
        @mkdir($this->dossier.'/shared');
        touch($this->dossier.'/shared/.installe');
        $this->assertTrue($i->dejaInstalle(), 'un site installé n\'est jamais réinstallé');
        unlink($this->dossier.'/shared/.installe');
        rmdir($this->dossier.'/shared');

        // Fiche signée par une autre clé que celle de l'installateur : refusée avant tout téléchargement.
        $this->publier('3.0.0');
        try {
            $i->fiche();
            $this->fail('fiche acceptée');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Signature de la version 3.0.0 invalide', $e->getMessage());
        }
        [$pointe] = \Installateur::dnsPointe('https://localhost', '127.0.0.1');
        $this->assertTrue($pointe);
        [$pointe] = \Installateur::dnsPointe('https://localhost', '203.0.113.9');
        $this->assertFalse($pointe, 'pas d\'installation si le DNS ne pointe pas sur la machine');
    }
}
