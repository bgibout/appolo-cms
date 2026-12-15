<?php

namespace Tests\Feature;

use Appolo\Cms\Conversion\Convertisseur;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Paquet\PaquetDeSite;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;
use ZipArchive;

/** Préalable L8 : conversion d'un ancien site irisv2-site (IrisPlay, Concours, OSCAR) en paquet appolo-cms/1. */
class ConversionTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    private const UUID = '0b6a2c1e-4f5d-4a8b-9c3d-2e1f0a9b8c7d';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->dossier = sys_get_temp_dir().'/conversion-'.uniqid();
        File::ensureDirectoryExists($this->dossier.'/stockage/media/'.self::UUID);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossier);
        parent::tearDown();
    }

    /** Ancien site : schéma d'irisv2-site (contenus, guides, comptes, demandes, révisions) et une table à lui. */
    private function ancienSite(): string
    {
        $base = $this->dossier.'/database.sqlite';
        $db = new PDO('sqlite:'.$base);
        $db->exec(<<<'SQL'
            create table users (id integer primary key, name varchar, email varchar, password varchar);
            create table media_folders (id integer primary key, name varchar, created_at datetime, updated_at datetime);
            create table media (id integer primary key, folder_id integer, uuid varchar, type varchar, name varchar, original_name varchar, mime varchar,
                size integer, width integer, height integer, variants text, alt varchar, credit varchar, caption varchar, focal_x integer, focal_y integer,
                created_at datetime, updated_at datetime);
            create table pages (id integer primary key, parent_id integer, title varchar, slug varchar, path varchar, is_home tinyint, status varchar,
                published_at datetime, blocks text, seo text, updated_by integer, created_at datetime, updated_at datetime);
            create table page_revisions (id integer primary key, page_id integer, user_id integer, data text, created_at datetime);
            create table guides (id integer primary key, title varchar, slug varchar, categorie varchar, chapo text, cover_media integer, author varchar,
                blocks text, faq text, status varchar, published_at datetime, seo text, created_at datetime, updated_at datetime);
            create table menus (id integer primary key, location varchar, name varchar, items text, created_at datetime, updated_at datetime);
            create table redirects (id integer primary key, from_path varchar, to_path varchar, status_code integer, hits integer, last_hit_at datetime,
                note varchar, created_at datetime, updated_at datetime);
            create table settings (key varchar primary key, value text, created_at datetime, updated_at datetime);
            create table demandes (id integer primary key, email varchar, message text);
            create table references_clients (id integer primary key, nom varchar);
            SQL);
        $t = '2026-11-28 10:00:00';
        $db->exec("insert into users values (1, 'Bernard', 'secret@exemple.test', 'motdepasse')");
        $db->exec("insert into demandes values (1, 'client@exemple.test', 'Bonjour')");
        $db->exec("insert into media_folders values (1, 'Captures', '$t', '$t')");
        $db->exec("insert into media values (7, 1, '".self::UUID."', 'image', 'Écran d''accueil', 'accueil.png', 'image/webp', 1200, 1600, 900, '[480,960]', 'Écran', null, null, 50, 50, '$t', '$t')");
        $blocsAccueil = json_encode([
            ['type' => 'hero', 'data' => ['titre' => 'Vos écrans, simplement', 'media' => 7]],
            ['type' => 'texte_visuel', 'data' => ['titre' => 'Créer', 'texte' => 'Un éditeur', 'bouton_libelle' => 'Voir', 'bouton_lien' => '/fonctionnalites', 'media' => 7]],
            ['type' => 'bloc_maison', 'data' => ['x' => 1]],
            ['type' => 'ancien_texte', 'data' => ['texte' => '<p>Renommé</p>']],
            ['type' => 'formulaire', 'data' => ['type' => 'demo', 'titre' => 'Voyons vos écrans']],
        ]);
        $db->prepare("insert into pages values (1, null, 'Accueil', null, '/', 1, 'publiee', '$t', ?, '{\"description\":\"Affichage dynamique\"}', 1, '$t', '$t')")->execute([$blocsAccueil]);
        $db->exec("insert into pages values (2, null, 'Tarifs', 'tarifs', '/tarifs', 0, 'publiee', '$t', '[]', null, 1, '$t', '$t')");
        $db->exec("insert into page_revisions values (1, 1, 1, '{}', '$t')");
        $db->exec("insert into guides values (1, 'Bien choisir son écran', 'bien-choisir', 'choisir', 'Chapô', 7, null, '[]', null, 'publiee', '$t', null, '$t', '$t')");
        $db->prepare("insert into menus values (1, 'principal', 'Principal', ?, '$t', '$t')")->execute([json_encode([['type' => 'page', 'page' => 2, 'label' => 'Tarifs']])]);
        $db->exec("insert into redirects values (1, '/prix', '/tarifs', 301, 12, null, 'ancien site', '$t', '$t')");
        $db->exec("insert into settings values ('telephone', '\"05 00 00 00 00\"', '$t', '$t'), ('reglage_disparu', '\"x\"', '$t', '$t')");
        file_put_contents($this->dossier.'/stockage/media/'.self::UUID.'/original.webp', 'image');
        file_put_contents($this->dossier.'/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>');

        return $base;
    }

    private function complements(): array
    {
        return [
            'reglages' => ['nom_site' => 'IrisPlay', 'guides_categories' => [['cle' => 'choisir', 'libelle' => 'Choisir et installer']], 'app_nom' => 'IrisPlay'],
            'theme' => ['preset' => 'irisplay'],
            'fichiers' => ['logo_media' => 'logo.svg'],
            'blocs' => ['ancien_texte' => 'texte'],
            'donnees' => [
                ['bloc' => 'formulaire', 'si' => ['type' => 'demo'], 'valeurs' => ['titre' => 'Écrasé ?', 'etapes' => ['Nous vous rappelons.'], 'libelle_societe' => 'Société ou organisme']],
                ['bloc' => 'formulaire', 'si' => ['type' => 'devis'], 'valeurs' => ['etapes' => ['Devis sous deux jours.']]],
            ],
        ];
    }

    public function test_conversion_puis_import_redonne_les_contenus_sans_comptes_ni_demandes(): void
    {
        $base = $this->ancienSite();
        $avant = hash_file('sha256', $base);
        $pagesAvant = Page::count();
        $sortie = $this->dossier.'/irisplay.cmspack.zip';

        ['manifeste' => $m, 'rapport' => $r] = (new Convertisseur($base, $this->dossier.'/stockage', $this->complements(), $this->dossier))->convertir($sortie);

        $this->assertSame($avant, hash_file('sha256', $base), 'l\'ancien site n\'est jamais modifié');
        $this->assertSame($pagesAvant, Page::count(), 'le site courant n\'est pas touché');
        $this->assertSame('appolo-cms/1', $m['format']);
        $this->assertSame(['pages' => 2, 'guides' => 1, 'realisations' => 0, 'categories' => 0, 'produits' => 0, 'medias' => 2], $m['contenus'], 'le logo s\'ajoute aux médias');
        $this->assertSame(['references_clients'], $r['tables_ignorees']);
        $this->assertSame(['reglage_disparu'], $r['reglages_ignores']);
        $this->assertSame(['bloc_maison'], array_keys($r['blocs_inconnus']));
        $this->assertSame(['ancien_texte → texte' => 1], $r['blocs_renommes']);
        $this->assertSame([], $r['medias_sans_fichier']);
        $this->assertSame([], $m['references_perdues']);
        $this->assertSame(['formulaire (pages /)' => ['etapes', 'libelle_societe']], $r['blocs_completes'], 'seules les clés vides, et seulement pour le bon formulaire');

        $zip = new ZipArchive;
        $zip->open($sortie);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            foreach (['secret@exemple.test', 'motdepasse', 'client@exemple.test'] as $absent) {
                $this->assertStringNotContainsString($absent, (string) $zip->getFromIndex($i), 'ni comptes ni demandes');
            }
        }
        $accueil = json_decode($zip->getFromName('pages/_accueil.json'), true);
        $zip->close();
        $tv = collect($accueil['blocks'])->firstWhere('type', 'texte_visuel')['data'];
        $this->assertSame([['libelle' => 'Voir', 'lien' => '/fonctionnalites', 'style' => 'secondaire']], $tv['boutons'], 'bloc remis à la version courante');
        $this->assertArrayNotHasKey('bouton_libelle', $tv);

        // Un bloc inconnu du CMS bloque l'import : on le retire dans les compléments.
        $this->assertStringContainsString('bloc_maison', implode(' ', PaquetDeSite::preparer($sortie, 'irisplay.cmspack.zip', 'installation')->simulation['bloquants']));
        $complements = $this->complements();
        $complements['blocs']['bloc_maison'] = null;
        ['rapport' => $r] = (new Convertisseur($base, $this->dossier.'/stockage', $complements, $this->dossier))->convertir($sortie);
        $this->assertSame([], $r['blocs_inconnus']);
        $this->assertSame(['bloc_maison' => ['pages /']], $r['blocs_retires']);

        $journal = PaquetDeSite::preparer($sortie, 'irisplay.cmspack.zip', 'installation');
        $this->assertSame([], $journal->simulation['bloquants']);
        PaquetDeSite::importer($journal);

        $this->assertSame('IrisPlay', Setting::siteName());
        $this->assertSame('05 00 00 00 00', Setting::get('telephone'));
        $this->assertSame('irisplay', Setting::get('theme')['preset'] ?? null);
        $logo = Media::find(Setting::get('logo_media'));
        $this->assertSame('svg', $logo?->type);
        $media = Media::where('uuid', self::UUID)->firstOrFail();
        $this->assertSame('Captures', $media->folder?->name);
        Storage::disk('public')->assertExists('media/'.self::UUID.'/original.webp');
        $accueil = Page::where('path', '/')->firstOrFail();
        $this->assertSame($media->id, $accueil->blocks[0]['data']['media'], 'les références suivent le nouvel identifiant du média');
        $this->assertSame(['hero', 'texte_visuel', 'texte', 'formulaire'], array_column($accueil->blocks, 'type'));
        $formulaire = $accueil->blocks[3]['data'];
        $this->assertSame(['Voyons vos écrans', ['Nous vous rappelons.'], 'Société ou organisme'], [$formulaire['titre'], $formulaire['etapes'], $formulaire['libelle_societe']]);
        $tarifs = Page::where('path', '/tarifs')->firstOrFail();
        $this->assertSame($tarifs->id, Menu::where('location', 'principal')->first()->items[0]['page']);
        $this->assertSame($media->id, (int) Guide::where('slug', 'bien-choisir')->value('cover_media'));
        $this->assertSame('/tarifs', Redirect::where('from_path', '/prix')->value('to_path'));
        $this->get('/tarifs')->assertOk();
        $this->assertSame(0, DB::table('demandes')->count());
    }

    public function test_commande_et_complements_refuses(): void
    {
        $base = $this->ancienSite();
        $complements = $this->dossier.'/complements.json';
        file_put_contents($complements, json_encode($this->complements()));
        $this->artisan('cms:convertir', ['base' => $base, 'sortie' => $this->dossier.'/a.cmspack.zip', '--stockage' => $this->dossier.'/stockage', '--complements' => $complements])
            ->expectsOutputToContain('2 page(s), 1 guide(s), 2 média(s)')
            ->expectsOutputToContain('Bloc inconnu du CMS « bloc_maison »')
            ->expectsOutputToContain('Table laissée de côté : references_clients')
            ->assertSuccessful();

        file_put_contents($complements, json_encode(['reglages' => ['couleur_maison' => 'rouge']]));
        $this->artisan('cms:convertir', ['base' => $base, 'sortie' => $this->dossier.'/b.cmspack.zip', '--complements' => $complements])
            ->expectsOutputToContain('réglage inconnu du CMS « couleur_maison »')->assertFailed();
        $this->assertFileDoesNotExist($this->dossier.'/b.cmspack.zip');

        $this->artisan('cms:convertir', ['base' => $base, 'sortie' => $this->dossier.'/c.cmspack.zip'])
            ->expectsOutputToContain('Média sans fichier : Écran d\'accueil')->assertSuccessful();
        $this->artisan('cms:convertir', ['base' => $this->dossier.'/absente.sqlite', 'sortie' => $this->dossier.'/d.cmspack.zip'])->assertFailed();
    }
}
