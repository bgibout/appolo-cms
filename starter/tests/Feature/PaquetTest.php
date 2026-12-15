<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Resources\PaquetImports\Pages\ListPaquetImports;
use Appolo\Cms\Filament\Resources\PaquetImports\Pages\SimulationPaquet;
use Appolo\Cms\Filament\Resources\PaquetImports\PaquetImportResource;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Commande;
use Appolo\Cms\Models\Demande;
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
use Appolo\Cms\Models\User;
use Appolo\Cms\Paquet\Exporteur;
use Appolo\Cms\Paquet\PaquetDeSite;
use Appolo\Cms\Support\MediaStore;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/** Lot L5 : paquet de site (appolo-cms/1), export, import en trois modes, simulation, annulation. */
class PaquetTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->dossier = sys_get_temp_dir().'/paquets-'.uniqid();
        mkdir($this->dossier);
    }

    private function png(int $w, int $h, array $rgb = [7, 67, 247]): string
    {
        $file = tempnam(sys_get_temp_dir(), 'img');
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, ...$rgb));
        imagepng($img, $file);

        return $file;
    }

    /** Un site complet : arborescence, références croisées, médias, guide, réalisation, menus, redirection, réglages, thème. */
    private function site(): void
    {
        $logo = MediaStore::create($this->png(400, 120), 'logo.png', ['alt' => 'Logo']);
        $visuel = MediaStore::create($this->png(1600, 900, [200, 40, 40]), 'visuel.png', ['alt' => 'Visuel de l\'accueil', 'focal_x' => 30]);
        Setting::put(['nom_site' => 'Site témoin', 'logo_media' => $logo->id, 'realisations_actives' => true,
            'realisations_services' => [['cle' => 'sites', 'libelle' => 'Sites web']], 'theme' => ['preset' => 'oscar', 'mode' => 'clair']]);

        $home = Page::create(['title' => 'Accueil', 'is_home' => true, 'status' => 'publiee', 'blocks' => [
            ['type' => 'hero', 'data' => ['titre' => 'Bienvenue', 'visuel' => 'image', 'media' => $visuel->id]],
        ], 'seo' => ['description' => 'Accueil du site témoin, pour l\'aller-retour du paquet.', 'image_media' => $visuel->id]]);
        $offres = Page::create(['title' => 'Offres', 'slug' => 'offres', 'status' => 'publiee', 'blocks' => [['type' => 'texte', 'data' => ['contenu' => '<p>Nos offres</p>']]]]);
        $tarifs = Page::create(['title' => 'Tarifs', 'slug' => 'tarifs', 'parent_id' => $offres->id, 'status' => 'publiee', 'blocks' => [['type' => 'texte', 'data' => ['contenu' => '<p>Les tarifs</p>']]]]);
        $merci = Page::create(['title' => 'Merci', 'slug' => 'merci', 'status' => 'publiee', 'blocks' => []]);
        $r = Realisation::create(['title' => 'Projet témoin', 'slug' => 'projet-temoin', 'client' => 'Client', 'services' => ['sites'], 'cover_media' => $visuel->id, 'status' => 'publiee',
            'blocks' => [['type' => 'cartes_secteurs', 'data' => ['titre' => 'Voir aussi', 'style' => 'pastilles', 'source' => 'choix', 'pages' => [$tarifs->id]]]]]);
        $offres->update(['blocks' => [
            ['type' => 'texte', 'data' => ['contenu' => '<p>Nos offres</p>']],
            ['type' => 'cartes_secteurs', 'data' => ['titre' => 'Nos offres', 'style' => 'pastilles', 'source' => 'enfants', 'parent' => $offres->id]],
            ['type' => 'formulaire', 'data' => ['type' => 'contact', 'page_merci' => $merci->id]],
            ['type' => 'dernieres_realisations', 'data' => ['titre' => 'Choisies', 'choix' => [(string) $r->id]]],
        ]]);
        Guide::create(['title' => 'Bien choisir', 'slug' => 'bien-choisir', 'categorie' => 'conseils', 'chapo' => 'Le chapô.', 'status' => 'publiee', 'cover_media' => $visuel->id,
            'faq' => [['question' => 'Combien ?', 'reponse' => 'Peu.']], 'blocks' => [['type' => 'texte', 'data' => ['contenu' => '<p>Conseil</p>']]]]);
        Menu::where('location', 'principal')->update(['items' => json_encode([['type' => 'page', 'page_id' => $home->id, 'label' => 'Accueil'],
            ['type' => 'page', 'page_id' => $offres->id, 'label' => 'Offres', 'enfants' => [['type' => 'page', 'page_id' => $tarifs->id, 'label' => 'Tarifs']]]])]);
        Cache::forget('menus');
        Redirect::create(['from_path' => '/ancienne', 'to_path' => '/offres/tarifs', 'status_code' => 301]);
        Demande::create(['type' => 'contact', 'prenom' => 'Secret', 'nom' => 'Demande', 'email' => 'x@exemple.test', 'message' => 'Ne doit pas voyager']);
    }

    /** HTML public de chaque adresse, sans ce qui change d'une requête à l'autre (jetons, identifiants locaux). */
    private function rendu(): array
    {
        $html = [];
        foreach (['/', '/offres', '/offres/tarifs', '/guides/bien-choisir', '/realisations', '/realisations/projet-temoin', '/ancienne'] as $url) {
            $r = $this->get($url);
            $html[$url] = $r->status().' '.preg_replace(['/name="(_token|jeton)" value="[^"]*"/', '/name="(page|merci)" value="\d+"/', '/\?v=\d+/', '/<!-- Livewire (Styles|Scripts) -->\s*(<style.*?<\/style>|<script.*?<\/script>)/s', '/\s+/'], ['', '', '', '', ' '], (string) $r->getContent().$r->headers->get('Location'));
        }

        return $html;
    }

    private function exporter(): string
    {
        $fichier = $this->dossier.'/site.cmspack.zip';
        (new Exporteur)->exporter($fichier);

        return $fichier;
    }

    /** Vide le site comme une installation neuve : contenus, médias (fichiers compris), réglages. */
    private function vider(): void
    {
        // Pages enfants d'abord (la clé parent_id interdit de supprimer un parent ; PRAGMA est sans effet dans la transaction du test).
        DB::table('page_revisions')->delete();
        while (DB::table('pages')->exists()) {
            DB::table('pages')->whereNotIn('id', DB::table('pages')->whereNotNull('parent_id')->select('parent_id'))->delete();
        }
        foreach (['page_revisions', 'guides', 'realisations', 'redirects', 'boutique_commandes', 'boutique_clients', 'boutique_produits', 'boutique_categories', 'media', 'media_folders', 'settings', 'menus', 'demandes'] as $table) {
            DB::table($table)->delete();
        }
        Storage::disk('public')->deleteDirectory('media');
        Cache::flush();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_aller_retour_sur_un_cms_vierge_redonne_un_site_identique(): void
    {
        $this->site();
        $avant = $this->rendu();
        $uuids = Media::pluck('uuid')->sort()->values()->all();
        $fichier = $this->exporter();

        $zip = new ZipArchive;
        $zip->open($fichier);
        $this->assertSame('appolo-cms/1', json_decode($zip->getFromName('manifest.json'), true)['format']);
        $this->assertNotFalse($zip->locateName('pages/offres--tarifs.json'));
        $this->assertFalse($zip->locateName('demandes.json'));
        foreach (['Secret', 'x@exemple.test', 'password'] as $absent) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $this->assertStringNotContainsString($absent, (string) $zip->getFromIndex($i), 'ni demandes ni comptes dans le paquet');
            }
        }
        $zip->close();

        $modifiee = Page::where('path', '/offres')->value('updated_at');
        $this->vider();
        $this->assertSame(404, $this->get('/offres')->status());
        $this->travel(5)->minutes(); // l'import a lieu plus tard : les dates de modification d'origine doivent rester.

        $journal = PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'installation');
        $this->assertSame([], $journal->simulation['bloquants']);
        PaquetDeSite::importer($journal);

        $this->assertSame($avant, $this->rendu());
        $this->assertSame($uuids, Media::pluck('uuid')->sort()->values()->all(), 'les médias gardent leur adresse');
        $this->assertSame(0, Demande::count());
        $this->assertSame('Site témoin', Setting::siteName());
        $this->assertEquals($modifiee, Page::where('path', '/offres')->value('updated_at'));
        $this->assertSame(1, Page::where('path', '/offres')->first()->revisions()->count(), 'squelette sans révision, puis une révision pour le contenu importé');
    }

    public function test_les_polices_deposees_voyagent_avec_le_paquet(): void
    {
        $this->site();
        Storage::disk('public')->put('polices/ma-police.woff2', 'wOF2-essai');
        Setting::put(['theme' => ['preset' => 'agence', 'police_titres' => 'site-ma-police', 'polices' => [['nom' => 'Ma police', 'famille' => 'sans', 'fichier' => 'polices/ma-police.woff2']]]]);
        $fichier = $this->exporter();

        $zip = new ZipArchive;
        $zip->open($fichier);
        $this->assertSame('wOF2-essai', $zip->getFromName('polices/ma-police.woff2'));
        $zip->close();

        $this->vider();
        Storage::disk('public')->deleteDirectory('polices');
        PaquetDeSite::importer(PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'installation'));

        $this->assertSame('wOF2-essai', Storage::disk('public')->get('polices/ma-police.woff2'));
        $this->get('/')->assertSee('font-family: "Ma police"', false);
    }

    public function test_la_boutique_voyage_sans_ses_clients_ni_ses_commandes(): void
    {
        $photo = MediaStore::create($this->png(800, 800), 'borne.png', ['alt' => 'Borne']);
        $cat = ProduitCategorie::create(['title' => 'Bornes', 'slug' => 'bornes', 'chapo' => 'Nos bornes.', 'cover_media' => $photo->id, 'ordre' => 2]);
        Produit::create(['sku' => 'BORNE-ABO', 'title' => 'Borne ethylia', 'slug' => 'borne', 'categorie_id' => $cat->id, 'chapo' => 'La borne.', 'photos' => [$photo->id],
            'caracteristiques' => [['libelle' => 'Poids', 'valeur' => '4 kg']], 'status' => 'publiee', 'blocks' => [['type' => 'texte', 'data' => ['contenu' => '<p>Détails</p>']]]]);
        $client = ClientBoutique::create(['email' => 'pro@garage.test', 'password' => 'mot de passe solide', 'societe' => 'Garage secret', 'siret' => '12345678900012', 'statut' => 'accepted']);
        Commande::create(['client_id' => $client->id, 'email' => 'pro@garage.test', 'nom' => 'Garage secret', 'lignes' => []]);
        $uuid = $photo->uuid;
        $fichier = $this->exporter();

        $zip = new ZipArchive;
        $zip->open($fichier);
        $this->assertNotFalse($zip->locateName('boutique/produits/borne.json'));
        $this->assertNotFalse($zip->locateName('boutique/categories/bornes.json'));
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $this->assertStringNotContainsString('garage', mb_strtolower((string) $zip->getFromIndex($i)), 'ni comptes pros ni commandes dans le paquet');
        }
        $zip->close();

        $this->vider();
        $journal = PaquetDeSite::importer(PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'installation'));
        $produit = Produit::sole();
        $media = Media::where('uuid', $uuid)->sole();
        $this->assertSame(['BORNE-ABO', 'bornes', [$media->id], 'publiee', '4 kg'], [$produit->sku, $produit->categorie->slug, $produit->photos, $produit->status, $produit->caracteristiques[0]['valeur']]);
        $this->assertSame([$media->id, 2, 'Nos bornes.'], [$produit->categorie->cover_media, $produit->categorie->ordre, $produit->categorie->chapo]);
        $this->assertSame(0, ClientBoutique::count() + Commande::count());
        $this->assertTrue((bool) Setting::get('boutique_active'), 'le module est activé par l\'import');

        $produit->update(['chapo' => 'Changé ici.']);
        $sim = PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'mise-a-jour')->simulation;
        $this->assertSame(['modifie'], array_column($sim['produits'], 'etat'));
        $this->assertSame(['identique'], array_column($sim['categories'], 'etat'));

        PaquetDeSite::annuler($journal->fresh());
        $this->assertSame(0, Produit::count() + ProduitCategorie::count());
    }

    public function test_simulation_bloc_par_bloc_et_mise_a_jour_au_choix(): void
    {
        $this->site();
        $fichier = $this->exporter();

        // Le site a changé depuis l'export : une page modifiée, une page en plus, une page supprimée.
        $tarifs = Page::where('path', '/offres/tarifs')->first();
        $tarifs->update(['title' => 'Tarifs 2027', 'blocks' => [['type' => 'texte', 'data' => ['contenu' => '<p>Nouveaux tarifs</p>']], ['type' => 'faq', 'data' => ['questions' => []]]]]);
        Page::create(['title' => 'Locale', 'slug' => 'locale', 'status' => 'publiee', 'blocks' => []]);
        Page::where('path', '/merci')->first()->delete();

        $journal = PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'mise-a-jour');
        $pages = collect($journal->simulation['pages'])->keyBy('cle');
        $this->assertSame(['identique', 'modifie', 'nouveau', 'absent'], [$pages['/']['etat'], $pages['/offres/tarifs']['etat'], $pages['/merci']['etat'], $pages['/locale']['etat']]);
        $this->assertSame(['title'], $pages['/offres/tarifs']['champs']);
        $this->assertSame([['rang' => 1, 'type' => 'Texte', 'etat' => 'modifie', 'champs' => ['contenu']], ['rang' => 2, 'type' => 'FAQ', 'etat' => 'retire', 'champs' => []]],
            $pages['/offres/tarifs']['blocs']);
        $this->assertSame('Tarifs 2027', $tarifs->fresh()->title, 'la simulation ne change rien');
        $this->assertSame('modifie', $pages['/offres']['etat'], 'la page de remerciement du formulaire a disparu ici : la page qui y renvoie diffère du paquet');

        // Par défaut, la mise à jour ajoute le nouveau et garde ce qui existe ; ici on choisit de remplacer les tarifs.
        PaquetDeSite::importer($journal, ['pages:/offres/tarifs' => 'remplacer', 'pages:/offres' => 'remplacer']);
        $this->assertSame('Tarifs', $tarifs->fresh()->title);
        $this->assertSame('Tarifs 2027', $tarifs->revisions()->skip(1)->first()->data['title'], 'la version remplacée reste dans les révisions');
        $this->assertTrue(Page::where('path', '/merci')->exists());
        $this->assertSame('publiee', Page::where('path', '/locale')->value('status'), 'la mise à jour ne touche pas aux pages absentes du paquet');
        // La page de remerciement recréée a un nouvel identifiant : le formulaire la retrouve par son adresse.
        $this->assertSame(Page::where('path', '/merci')->value('id'), Page::where('path', '/offres')->first()->blocks[2]['data']['page_merci']);
    }

    public function test_remplacement_passe_les_pages_absentes_en_brouillon_sans_les_effacer(): void
    {
        $this->site();
        $fichier = $this->exporter();
        Page::create(['title' => 'Hors paquet', 'slug' => 'hors-paquet', 'status' => 'publiee', 'blocks' => []]);
        Page::where('path', '/offres')->first()->update(['title' => 'Offres modifiées']);

        PaquetDeSite::importer(PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'remplacement'));

        $this->assertSame('brouillon', Page::where('path', '/hors-paquet')->value('status'));
        $this->assertSame('Offres', Page::where('path', '/offres')->value('title'));
    }

    public function test_annulation_remet_le_site_dans_son_etat_d_avant(): void
    {
        $this->site();
        $fichier = $this->exporter();
        // Après l'export, le site change : le paquet les annule, puis l'annulation de l'import les rétablit.
        $offres = Page::where('path', '/offres')->first();
        $offres->update(['title' => 'Offres locales']);
        Page::where('path', '/merci')->first()->delete();
        $logo = Media::where('original_name', 'logo.png')->first();
        MediaStore::replace($logo, $this->png(400, 120, [0, 200, 0]), 'logo.png');
        $empreinte = md5((string) Storage::disk('public')->get($logo->fresh()->path()));
        Setting::put(['nom_site' => 'Nom local']);
        $avant = $this->rendu();

        $journal = PaquetDeSite::importer(PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'remplacement'));
        $this->assertSame('Offres', $offres->fresh()->title);
        $this->assertTrue(Page::where('path', '/merci')->exists());
        $this->assertNotSame($empreinte, md5((string) Storage::disk('public')->get($logo->fresh()->path())));
        $this->assertSame('Site témoin', Setting::siteName());

        PaquetDeSite::annuler($journal->fresh());
        $this->assertSame('annule', $journal->fresh()->statut);
        $this->assertSame('Offres locales', $offres->fresh()->title);
        $this->assertFalse(Page::where('path', '/merci')->exists());
        $this->assertSame($empreinte, md5((string) Storage::disk('public')->get($logo->fresh()->path())), 'le fichier remplacé est remis');
        $this->assertSame('Nom local', Setting::siteName());
        $this->assertSame($avant, $this->rendu());

        $this->expectException(RuntimeException::class);
        PaquetDeSite::annuler($journal->fresh());
    }

    public function test_paquets_refuses(): void
    {
        $this->site();
        $fichier = $this->exporter();

        // Installation sur un site qui a déjà du contenu.
        $journal = PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'installation');
        $this->assertStringContainsString('n\'est pas vierge', $journal->simulation['bloquants'][0]);

        // Bloc inconnu de ce CMS (paquet d'une version plus récente) : l'import est bloqué.
        $zip = new ZipArchive;
        $zip->open($fichier);
        $manifeste = json_decode($zip->getFromName('manifest.json'), true);
        $manifeste['blocs']['bloc_du_futur'] = 1;
        $manifeste['blocs']['hero'] = 99;
        $zip->addFromString('manifest.json', json_encode($manifeste));
        $zip->close();
        $bloquants = PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'mise-a-jour')->simulation['bloquants'];
        $this->assertCount(2, $bloquants);
        $this->assertStringContainsString('« bloc_du_futur » inconnu', implode("\n", $bloquants));
        $this->assertStringContainsString('version 99', implode("\n", $bloquants));
        $this->artisan('cms:importer', ['fichier' => $fichier, '--oui' => true])->assertFailed();

        // Fichier modifié après l'export : refusé avant toute simulation.
        $zip->open($fichier);
        $zip->addFromString('pages/offres.json', '{"path":"/offres","title":"Piraté"}');
        $zip->close();
        $this->expectExceptionMessage('Fichier abîmé ou inattendu dans le paquet : pages/offres.json');
        PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'mise-a-jour');
    }

    public function test_prerequis_du_paquet_modules_et_extensions(): void
    {
        $this->site();
        Setting::put(['realisations_actives' => true]);
        $fichier = $this->exporter();
        $zip = new ZipArchive;
        $zip->open($fichier);
        $requis = json_decode($zip->getFromName('manifest.json'), true)['requis'];
        $this->assertSame('appolo/cms', $requis['cms']['paquet']);
        $this->assertSame(['realisations', 'guides'], $requis['modules']);
        $this->assertSame([], $requis['extensions'], 'tous les blocs viennent du CMS');

        // Le site qui reçoit a le module éteint : il s'active à l'import, et l'annulation l'éteint de nouveau.
        Setting::put(['realisations_actives' => false]);
        $journal = PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'mise-a-jour');
        $module = collect($journal->simulation['prerequis'])->firstWhere('cle', 'module:realisations');
        $this->assertSame('a_activer', $module['etat']);
        $this->assertSame([], $journal->simulation['bloquants']);
        PaquetDeSite::importer($journal, ['reglages' => 'ignorer']);
        $this->assertTrue((bool) Setting::get('realisations_actives'));
        PaquetDeSite::annuler($journal->fresh());
        $this->assertFalse((bool) Setting::get('realisations_actives'));

        // Paquet qui demande une extension absente d'ici : l'import attend son installation, la commande est donnée.
        $manifeste = json_decode($zip->getFromName('manifest.json'), true);
        $manifeste['requis']['extensions'] = ['appolo/bloc-carte' => 'v1.2.3'];
        $manifeste['requis']['blocs_paquets'] = ['carte_interactive' => 'appolo/bloc-carte'];
        $manifeste['blocs']['carte_interactive'] = 1;
        $zip->addFromString('manifest.json', json_encode($manifeste));
        $zip->close();
        $sim = PaquetDeSite::preparer($fichier, 'site.cmspack.zip', 'mise-a-jour')->simulation;
        $this->assertSame('a_installer', collect($sim['prerequis'])->firstWhere('cle', 'extension:appolo/bloc-carte')['etat']);
        $this->assertSame(['composer require appolo/bloc-carte:"^1.2.0"'], $sim['commandes']);
        $this->assertStringContainsString('installer l\'extension appolo/bloc-carte', implode("\n", $sim['bloquants']));

        $this->artisan('cms:importer', ['fichier' => $fichier, '--simuler' => true])
            ->expectsOutputToContain('Prérequis')->expectsOutputToContain('composer require appolo/bloc-carte');
    }

    public function test_commandes_exporter_importer_annuler(): void
    {
        $this->site();
        $fichier = $this->dossier.'/cli.cmspack.zip';
        $this->artisan('cms:exporter', ['fichier' => $fichier])->expectsOutputToContain('4 page(s), 1 guide(s), 1 réalisation(s), 2 média(s)')->assertSuccessful();
        Page::where('path', '/offres')->first()->update(['title' => 'Changée']);

        $this->artisan('cms:importer', ['fichier' => $fichier, '--simuler' => true])
            ->expectsOutputToContain('Modifié')->expectsOutputToContain('rien n\'a été modifié')->assertSuccessful();
        $this->assertSame('Changée', Page::where('path', '/offres')->value('title'));

        $this->artisan('cms:importer', ['fichier' => $fichier, '--choix' => 'remplacer', '--oui' => true])->expectsOutputToContain('terminé')->assertSuccessful();
        $this->assertSame('Offres', Page::where('path', '/offres')->value('title'));

        $this->artisan('cms:annuler-import', ['--oui' => true])->expectsOutputToContain('annulé')->assertSuccessful();
        $this->assertSame('Changée', Page::where('path', '/offres')->value('title'));
        $this->assertSame(['simule', 'annule'], PaquetImport::orderBy('id')->pluck('statut')->all(), 'la simulation reste une simulation, l\'import annulé est noté');
    }

    public function test_ecran_d_admin_du_paquet_de_site(): void
    {
        $this->site();
        $this->actingAs(User::factory()->create());
        $this->get('/admin/paquet-imports')->assertOk()->assertSee('Exporter le site')->assertSee('Importer un paquet');

        // Exporter télécharge le paquet ; Importer le garde, simule et mène à la simulation.
        $liste = Livewire::test(ListPaquetImports::class);
        $liste->callAction('exporter')->assertFileDownloaded();
        $fichier = $this->exporter();
        Page::where('path', '/offres')->first()->update(['title' => 'Offres locales']);
        $upload = UploadedFile::fake()->createWithContent('site.cmspack.zip', (string) file_get_contents($fichier));
        Livewire::test(ListPaquetImports::class)->callAction('importer', ['fichier' => $upload, 'mode' => 'mise-a-jour'])->assertHasNoActionErrors();
        $journal = PaquetImport::latest('id')->first();
        $this->assertSame('simule', $journal->statut);
        $this->assertSame([], Storage::disk('local')->files('paquets/arrivee'), 'le fichier envoyé ne traîne pas');

        $this->get(PaquetImportResource::getUrl('simulation', ['record' => $journal]))->assertOk()
            ->assertSee('Offres')->assertSee('Modifié')->assertSee('Importer');
        $this->assertSame('Offres locales', Page::where('path', '/offres')->value('title'), 'rien n\'est appliqué avant « Importer »');

        $page = Livewire::test(SimulationPaquet::class, ['record' => $journal->id]);
        $page->call('choisirTout', 'pages', 'remplacer')->callAction('importer');
        $this->assertSame('applique', $journal->fresh()->statut);
        $this->assertSame('Offres', Page::where('path', '/offres')->value('title'));

        Livewire::test(SimulationPaquet::class, ['record' => $journal->id])->assertActionVisible('annuler')->callAction('annuler');
        $this->assertSame('annule', $journal->fresh()->statut);
        $this->assertSame('Offres locales', Page::where('path', '/offres')->value('title'));

        $this->actingAs(User::factory()->create(['role' => 'editeur']));
        $this->get('/admin/paquet-imports')->assertForbidden();
    }
}
