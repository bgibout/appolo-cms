<?php

namespace Tests\Feature;

use Appolo\Cms\Blocks\Catalogue;
use Appolo\Cms\Filament\Pages\Configuration\Apparence;
use Appolo\Cms\Filament\Pages\Configuration\Liaisons;
use Appolo\Cms\Filament\Pages\Configuration\Modules;
use Appolo\Cms\Filament\Resources\Pages\Pages\EditPage;
use Appolo\Cms\Gestion\GestionLeads;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Paquet\Portable;
use Appolo\Cms\Support\Integrations;
use Appolo\Cms\Support\Modules as ListeModules;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Livewire\Livewire;
use Tests\TestCase;

/** Configuration en admin : modules activables et liaisons (Gestion, destinataires, clé PageSpeed). */
class ConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['cms.gestion.url' => null, 'cms.gestion.secret' => null, 'cms.diagnostic.pagespeed_key' => null]);
    }

    public function test_en_tete_des_pages_regle_dans_apparence(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(Apparence::class)->fillForm(['pages_entete' => 'large'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('large', Setting::get('pages_entete'));
    }

    public function test_titre_et_description_trop_longs_s_enregistrent_avec_un_avertissement(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $page = Page::create(['title' => 'Longue', 'slug' => 'longue', 'status' => 'publiee', 'blocks' => [],
            'seo' => ['title' => str_repeat('Titre long ', 7), 'description' => str_repeat('Description longue. ', 9)]]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('save')->assertHasNoFormErrors()->assertSee('Google coupera sans doute la fin du titre', false);
    }

    public function test_module_diagnostic_desactive_par_defaut(): void
    {
        $this->assertFalse(ListeModules::actif('diagnostic'));
        $this->assertNotContains('diagnostic', Catalogue::enabled());

        $page = Page::create(['title' => 'Audit', 'slug' => 'audit', 'status' => 'publiee', 'published_at' => now(),
            'blocks' => [['type' => 'diagnostic', 'data' => ['titre' => 'Votre site']]]]);
        $this->get('/audit')->assertOk()->assertDontSee('id="diagnostic"', false);
        $this->withoutMiddleware(ThrottleRequests::class)->post('/diagnostic-offert', ['site' => 'exemple.fr'])->assertNotFound();

        Setting::put(['diagnostic_actif' => true]);
        $this->assertContains('diagnostic', Catalogue::enabled());
        $this->get('/audit')->assertOk()->assertSee('id="diagnostic"', false);
    }

    public function test_les_liaisons_se_reglent_en_admin_et_le_secret_est_chiffre(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Liaisons::class)
            ->fillForm(['gestion_url' => 'https://gestion.test/prospects/appolo', 'secrets' => ['gestion_secret' => 'tres-secret'],
                'gestion_source' => 'appolo.fr', 'demandes_destinataires' => 'a@appolo.test, b@appolo.test'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertTrue((new GestionLeads)->configured());
        $this->assertSame('tres-secret', Integrations::gestionSecret());
        $this->assertNotSame('tres-secret', Setting::get('gestion_secret'));
        $this->assertSame(['a@appolo.test', 'b@appolo.test'], Integrations::destinataires());
        $this->assertSame('appolo.fr', Integrations::gestionSource());

        // Laissé vide, le secret est gardé ; jamais renvoyé au navigateur.
        Livewire::test(Liaisons::class)->assertDontSee('tres-secret')->call('save')->assertHasNoFormErrors();
        $this->assertSame('tres-secret', Integrations::gestionSecret());

        Livewire::test(Liaisons::class)->fillForm(['secrets_effacer' => ['gestion_secret' => true]])->call('save');
        $this->assertNull(Integrations::gestionSecret());

        Livewire::test(Liaisons::class)->fillForm(['demandes_destinataires' => 'pas-une-adresse'])->call('save')
            ->assertHasFormErrors(['demandes_destinataires']);
    }

    public function test_module_diagnostic_et_cle_pagespeed(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Modules::class)
            ->fillForm(['diagnostic_actif' => true, 'secrets' => ['pagespeed_key' => 'cle-google'], 'diagnostic_rappel' => 'sous 24 h', 'diagnostic_par_email' => 5])
            ->call('save')->assertHasNoFormErrors();

        $this->assertTrue(ListeModules::actif('diagnostic'));
        $this->assertSame('cle-google', Integrations::pageSpeedKey());
        $this->assertSame("sous 24\u{00A0}h", Integrations::rappel());
        $this->assertSame(5, Integrations::diagnosticsParEmail());
    }

    public function test_les_liaisons_ne_partent_pas_dans_le_paquet(): void
    {
        Setting::put(['gestion_url' => 'https://gestion.test/x', 'demandes_destinataires' => 'a@appolo.test']);
        Integrations::enregistrerSecret('gestion_secret', 's');
        Integrations::enregistrerSecret('pagespeed_key', 'k');

        foreach (Integrations::CLES as $cle) {
            $this->assertContains($cle, Portable::REGLAGES_EXCLUS);
        }
    }

    public function test_le_redacteur_n_ouvre_pas_la_configuration(): void
    {
        $this->actingAs(User::factory()->redacteur()->create());
        $this->get('/admin/configuration/modules')->assertForbidden();
        $this->get('/admin/configuration/liaisons')->assertForbidden();
    }
}
