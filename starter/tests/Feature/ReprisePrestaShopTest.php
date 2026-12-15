<?php

namespace Tests\Feature;

use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Boutique\Reprise\PrestaShop;
use Appolo\Cms\Filament\Resources\ClientsBoutique\Pages\ListClientsBoutique;
use Appolo\Cms\Mail\Boutique\CompteDecide;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Support\Integrations;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Lot B5 de la boutique : reprise de l'ancienne boutique PrestaShop (fiches et comptes) et invitation des comptes repris. */
class ReprisePrestaShopTest extends TestCase
{
    use RefreshDatabase;

    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        Cache::flush();
        CatalogueGestion::reinitialiser();
        Mail::fake();
        Setting::put(['boutique_active' => true, 'boutique_url' => 'https://gestion.test']);
        Integrations::enregistrerSecret('boutique_jeton', 'jeton-de-test');
        Integrations::enregistrerSecret('boutique_webhook_secret', 'secret-webhook');
        $this->base = sys_get_temp_dir().'/prestashop-'.uniqid().'.sqlite';
        touch($this->base);
        config(['database.connections.ps_test' => ['driver' => 'sqlite', 'database' => $this->base, 'prefix' => '', 'foreign_key_constraints' => false]]);
        $this->prestashop();
    }

    protected function tearDown(): void
    {
        DB::disconnect('ps_test');
        DB::disconnect('cms_prestashop');
        @unlink($this->base);
        parent::tearDown();
    }

    /** Une petite base PrestaShop : deux langues, catégories, trois produits, trois clients. */
    private function prestashop(): void
    {
        $s = Schema::connection('ps_test');
        $s->create('ps_lang', fn (Blueprint $t) => [$t->integer('id_lang'), $t->string('iso_code')]);
        $s->create('ps_customer', function (Blueprint $t) {
            $t->integer('id_customer');
            foreach (['email', 'firstname', 'lastname', 'company', 'siret', 'passwd', 'date_add'] as $c) {
                $t->string($c)->nullable();
            }
            foreach (['active', 'deleted', 'is_guest'] as $c) {
                $t->integer($c)->default(0);
            }
        });
        $s->create('ps_address', function (Blueprint $t) {
            $t->integer('id_address');
            $t->integer('id_customer');
            $t->string('company')->nullable();
            $t->string('phone')->nullable();
            $t->string('phone_mobile')->nullable();
            $t->integer('deleted')->default(0);
        });
        $s->create('ps_product', fn (Blueprint $t) => [$t->integer('id_product'), $t->string('reference')->nullable(), $t->integer('active'), $t->integer('id_category_default')]);
        $s->create('ps_product_lang', function (Blueprint $t) {
            foreach (['id_product', 'id_shop', 'id_lang'] as $c) {
                $t->integer($c);
            }
            foreach (['name', 'description', 'description_short', 'link_rewrite', 'meta_title', 'meta_description'] as $c) {
                $t->text($c)->nullable();
            }
        });
        $s->create('ps_category', fn (Blueprint $t) => [$t->integer('id_category'), $t->integer('id_parent'), $t->integer('level_depth'), $t->integer('is_root_category'), $t->integer('position')]);
        $s->create('ps_category_lang', function (Blueprint $t) {
            foreach (['id_category', 'id_shop', 'id_lang'] as $c) {
                $t->integer($c);
            }
            foreach (['name', 'description', 'link_rewrite'] as $c) {
                $t->text($c)->nullable();
            }
        });
        $s->create('ps_category_product', fn (Blueprint $t) => [$t->integer('id_category'), $t->integer('id_product'), $t->integer('position')]);
        $s->create('ps_image', fn (Blueprint $t) => [$t->integer('id_image'), $t->integer('id_product'), $t->integer('position'), $t->integer('cover')->nullable()]);
        $s->create('ps_feature_product', fn (Blueprint $t) => [$t->integer('id_feature'), $t->integer('id_product'), $t->integer('id_feature_value')]);
        $s->create('ps_feature_lang', fn (Blueprint $t) => [$t->integer('id_feature'), $t->integer('id_lang'), $t->string('name')]);
        $s->create('ps_feature_value_lang', fn (Blueprint $t) => [$t->integer('id_feature_value'), $t->integer('id_lang'), $t->string('value')]);

        $db = DB::connection('ps_test');
        $db->table('ps_lang')->insert([['id_lang' => 1, 'iso_code' => 'en'], ['id_lang' => 2, 'iso_code' => 'fr']]);
        $db->table('ps_category')->insert([
            ['id_category' => 1, 'id_parent' => 0, 'level_depth' => 0, 'is_root_category' => 0, 'position' => 0],
            ['id_category' => 2, 'id_parent' => 1, 'level_depth' => 1, 'is_root_category' => 1, 'position' => 0],
            ['id_category' => 3, 'id_parent' => 2, 'level_depth' => 2, 'is_root_category' => 0, 'position' => 4],
        ]);
        foreach ([[2, 'Accueil', 'accueil'], [3, 'Éthylotests', 'ethylotests']] as [$id, $nom, $slug]) {
            $db->table('ps_category_lang')->insert([
                ['id_category' => $id, 'id_shop' => 1, 'id_lang' => 2, 'name' => $nom, 'link_rewrite' => $slug, 'description' => '<p>Nos '.$nom.'</p>'],
                ['id_category' => $id, 'id_shop' => 1, 'id_lang' => 1, 'name' => 'EN '.$nom, 'link_rewrite' => 'en-'.$slug, 'description' => null],
            ]);
        }
        $db->table('ps_product')->insert([
            ['id_product' => 10, 'reference' => 'ETH-01', 'active' => 1, 'id_category_default' => 3],
            ['id_product' => 11, 'reference' => '', 'active' => 1, 'id_category_default' => 2],
            ['id_product' => 12, 'reference' => 'KIT-PRO', 'active' => 0, 'id_category_default' => 2],
        ]);
        foreach ([[10, 'Éthylotest jetable', 'ethylotest-jetable'], [11, 'Sans référence', 'sans-reference'], [12, 'Kit pro', 'kit-pro']] as [$id, $nom, $slug]) {
            foreach ([1, 2] as $shop) {
                $db->table('ps_product_lang')->insert(['id_product' => $id, 'id_shop' => $shop, 'id_lang' => 2, 'name' => $nom, 'link_rewrite' => $slug,
                    'description_short' => '<p>Court &amp; <b>clair</b>.</p>', 'meta_title' => $nom.' pas cher', 'meta_description' => null,
                    'description' => '<p style="color:red" class="x">Normes <strong>NF</strong>.</p><p>&nbsp;</p><script>alert(1)</script><ul><li>Un</li></ul>']);
            }
        }
        // Comme sur ethylia.pro : rangé par défaut dans « Accueil », sa vraie catégorie à côté.
        $db->table('ps_category_product')->insert([['id_category' => 2, 'id_product' => 11, 'position' => 0], ['id_category' => 3, 'id_product' => 11, 'position' => 1]]);
        $db->table('ps_image')->insert([['id_image' => 123, 'id_product' => 10, 'position' => 2, 'cover' => 1], ['id_image' => 124, 'id_product' => 10, 'position' => 1, 'cover' => null]]);
        $db->table('ps_feature_lang')->insert(['id_feature' => 1, 'id_lang' => 2, 'name' => 'Norme']);
        $db->table('ps_feature_value_lang')->insert(['id_feature_value' => 5, 'id_lang' => 2, 'value' => 'NF X 20-702']);
        $db->table('ps_feature_product')->insert(['id_feature' => 1, 'id_product' => 10, 'id_feature_value' => 5]);

        $db->table('ps_customer')->insert([
            ['id_customer' => 1, 'email' => 'Garage@Martin.fr', 'firstname' => 'Camille', 'lastname' => 'Martin', 'company' => 'Garage Martin', 'siret' => '123 456 789 00012',
                'passwd' => password_hash('ancien mot de passe', PASSWORD_BCRYPT, ['cost' => 10]), 'date_add' => '2019-03-01 10:00:00', 'active' => 1],
            ['id_customer' => 2, 'email' => 'bar@exemple.fr', 'firstname' => 'Lou', 'lastname' => 'Bar', 'company' => null, 'siret' => '98765432100019',
                'passwd' => md5('cle1234'), 'date_add' => '2020-01-01 10:00:00', 'active' => 1],
            ['id_customer' => 3, 'email' => 'sans@siret.fr', 'firstname' => 'Sam', 'lastname' => 'Sans', 'company' => 'Sans SIRET', 'siret' => null, 'passwd' => 'x', 'date_add' => null, 'active' => 1],
            ['id_customer' => 4, 'email' => 'parti@exemple.fr', 'firstname' => 'A', 'lastname' => 'B', 'company' => 'Parti', 'siret' => '11111111100011', 'passwd' => 'x', 'date_add' => null, 'active' => 0],
        ]);
        $db->table('ps_address')->insert(['id_address' => 1, 'id_customer' => 2, 'company' => 'Bar du Port', 'phone' => '0559000000', 'phone_mobile' => null]);
    }

    private function source(): string
    {
        return 'sqlite:///'.$this->base;
    }

    public function test_essai_ne_touche_a_rien(): void
    {
        Http::fake();
        $this->artisan('cms:reprise-prestashop', ['--source' => $this->source(), '--essai' => true])
            ->expectsOutputToContain('pas de référence')->expectsOutputToContain('pas de SIRET')->expectsOutputToContain('Essai : rien n\'a été enregistré.')
            ->assertSuccessful();
        $this->assertSame(0, Produit::count() + ClientBoutique::count());
        Http::assertNothingSent();
    }

    public function test_fiches_reprises_avec_categorie_photos_et_caracteristiques(): void
    {
        $img = imagecreatetruecolor(600, 600);
        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        Http::fake([
            'ethylia.pro/img/p/1/2/3/123.jpg' => Http::response($png, 200, ['Content-Type' => 'image/png']),
            'ethylia.pro/*' => Http::response('', 404),
        ]);
        $this->artisan('cms:reprise-prestashop', ['--source' => $this->source(), '--fiches' => true, '--images' => 'https://ethylia.pro', '--publier' => true])->assertSuccessful();

        $fiche = Produit::where('sku', 'ETH-01')->sole();
        $this->assertSame(['Éthylotest jetable', 'ethylotest-jetable', 'ethylotests', 'publiee', 'Court & clair.', 'Éthylotest jetable pas cher'],
            [$fiche->title, $fiche->slug, $fiche->categorie->slug, $fiche->status, $fiche->chapo, $fiche->seo['title']]);
        $this->assertCount(1, $fiche->photos, 'image 123 reprise, 124 introuvable');
        $this->assertSame([['libelle' => 'Norme', 'valeur' => 'NF X 20-702']], $fiche->caracteristiques);
        $contenu = $fiche->blocks[0]['data']['contenu'];
        $this->assertSame('<p>Normes <strong>NF</strong>.</p><ul><li>Un</li></ul>', $contenu);
        $this->assertSame('Nos Éthylotests', $fiche->categorie->chapo);

        $kit = Produit::where('sku', 'KIT-PRO')->sole();
        $this->assertSame(['brouillon', 'produits'], [$kit->status, $kit->categorie->slug], 'inactive là-bas : brouillon ; catégorie d\'accueil : « Produits »');
        $this->assertSame(2, Produit::count(), 'sans référence : ignorée');

        $fiche->update(['title' => 'Rédigée ici']);
        $this->artisan('cms:reprise-prestashop', ['--source' => $this->source(), '--fiches' => true])->expectsOutputToContain('déjà là')->assertSuccessful();
        $this->assertSame(['Rédigée ici', 2], [$fiche->fresh()->title, Produit::count()], 'relance sans doublon ni écrasement');
    }

    public function test_fiche_sans_reference_reliee_par_la_correspondance_dans_sa_vraie_categorie(): void
    {
        Http::fake();
        $fichier = tempnam(sys_get_temp_dir(), 'corresp');
        file_put_contents($fichier, "id;code\n11;ETH-02\n12;\n");
        try {
            $this->artisan('cms:reprise-prestashop', ['--source' => $this->source(), '--fiches' => true, '--correspondance' => $fichier])->assertSuccessful();
        } finally {
            @unlink($fichier);
        }
        $this->assertSame(['ethylotests', 'Sans référence'], [Produit::where('sku', 'ETH-02')->sole()->categorie->slug, Produit::where('sku', 'ETH-02')->sole()->title]);
        $this->assertTrue(Produit::where('sku', 'KIT-PRO')->exists(), 'ligne sans code : référence d\'origine gardée');

        $this->artisan('cms:reprise-prestashop', ['--source' => $this->source(), '--fiches' => true, '--correspondance' => '/nulle/part.csv'])
            ->expectsOutputToContain('Correspondance introuvable')->assertFailed();
    }

    public function test_siret_retrouve_dans_une_saisie_libre(): void
    {
        $this->assertSame(['98296240900016', '90422780800014', '12345678900012', '753875236', ''],
            array_map(PrestaShop::siret(...), ['982 962 409 000 16', '904227808 / 90422780800014', '123.456.789-00012', '753875236', 'aucun']));
    }

    public function test_comptes_envoyes_a_la_gestion_puis_invites_a_la_validation(): void
    {
        Http::fake([
            'gestion.test/api/v1/boutique/accounts/*' => Http::sequence()
                ->push(['account' => ['status' => 'pending']])
                ->push(['message' => 'x', 'errors' => ['siret' => ['Établissement fermé dans SIRENE.']]], 422),
        ]);
        $this->artisan('cms:reprise-prestashop', ['--source' => $this->source(), '--comptes' => true])
            ->expectsOutputToContain('Établissement fermé')->assertSuccessful();

        $client = ClientBoutique::sole();
        $this->assertSame(['garage@martin.fr', 'Garage Martin', '12345678900012', ClientBoutique::PENDING, '1'], [$client->email, $client->societe, $client->siret, $client->statut, $client->reprise_id]);
        $this->assertTrue($client->estRepris());
        $this->assertTrue(password_verify('ancien mot de passe', $client->getAuthPassword()), 'mot de passe PrestaShop 1.7 gardé');
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/accounts/'.$client->cle) && $r['siret'] === '12345678900012' && str_contains($r['message'], 'client n° 1 depuis le 01/03/2019'));

        // La gestion valide : e-mail « compte ouvert » avec le lien pour choisir un mot de passe.
        $json = json_encode(['id' => 'evt-1', 'event' => 'account.accepted', 'account' => ['id' => $client->cle, 'status' => 'accepted']]);
        $t = time();
        $this->call('POST', '/_cms/boutique/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_APPOLO_TIMESTAMP' => (string) $t,
            'HTTP_X_APPOLO_SIGNATURE' => 'sha256='.hash_hmac('sha256', $t.'.'.$json, 'secret-webhook')], $json)->assertOk();
        $lien = null;
        Mail::assertSent(CompteDecide::class, function (CompteDecide $mail) use (&$lien) {
            $html = $mail->render();
            preg_match('#href="([^"]*mot-de-passe/[^"]+)"#', $html, $m);
            $lien = html_entity_decode($m[1] ?? '');

            return str_contains($html, 'mot de passe habituel') && str_contains($mail->envelope()->subject, 'nouvelle boutique');
        });
        $this->assertNotNull($client->fresh()->invite_at);

        // Le lien vaut deux semaines (un lien « mot de passe oublié », une heure).
        $this->travel(10)->days();
        $this->get($lien)->assertOk()->assertSee('name="invitation" value="1"', false);
        parse_str((string) parse_url($lien, PHP_URL_QUERY), $q);
        $jeton = basename((string) parse_url($lien, PHP_URL_PATH));
        $this->post('/espace-pro/nouveau-mot-de-passe', ['jeton' => $jeton, 'email' => $q['email'], 'password' => 'nouveau mot de passe', 'password_confirmation' => 'nouveau mot de passe'])
            ->assertSessionHasErrors('email');
        $this->post('/espace-pro/nouveau-mot-de-passe', ['jeton' => $jeton, 'email' => $q['email'], 'invitation' => 1, 'password' => 'nouveau mot de passe', 'password_confirmation' => 'nouveau mot de passe'])
            ->assertRedirect(route('espace-pro.connexion'));
        $this->assertTrue(password_verify('nouveau mot de passe', $client->fresh()->getAuthPassword()));
    }

    public function test_admin_renvoie_l_invitation(): void
    {
        $client = ClientBoutique::create(['email' => 'bar@exemple.fr', 'societe' => 'Bar du Port', 'siret' => '98765432100019', 'statut' => ClientBoutique::ACCEPTED]);
        $client->forceFill(['repris_at' => now()])->save();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(ListClientsBoutique::class)
            ->callTableAction('inviter', $client)->assertNotified('Invitation envoyée');
        Mail::assertSent(CompteDecide::class, fn (CompteDecide $m) => str_contains($m->render(), 'choisissez votre mot de passe'));
        $this->assertNotNull($client->fresh()->invite_at);
    }
}
