<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Resources\Realisations\Pages\EditRealisation;
use Appolo\Cms\Filament\Resources\Realisations\RealisationResource;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Lot L4 : rubrique Réalisations (portfolio d'appolo.fr), activée par réglage, avec son bloc « Dernières réalisations ». */
class RealisationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Setting::put(['realisations_actives' => true, 'realisations_services' => [
            ['cle' => 'sites', 'libelle' => 'Sites web'], ['cle' => 'applis', 'libelle' => 'Applications'], ['cle' => 'studio', 'libelle' => 'Studio graphique'],
        ]]);
    }

    private function realisation(array $attributs = []): Realisation
    {
        return Realisation::create($attributs + [
            'title' => 'Un site pour Aquitaine Isol', 'slug' => 'aquitaine-isol', 'client' => 'Aquitaine Isol', 'annee' => 2026,
            'services' => ['sites'], 'chapo' => 'Refonte du site d\'un isolateur girondin.', 'lien' => 'https://www.aquitaine-isol.fr',
            'equipe' => [['nom' => 'Bernard', 'role' => 'Chef de projet']], 'outils' => ['WordPress', 'Salient'],
            'blocks' => [['type' => 'texte', 'data' => ['titre' => 'Le contexte', 'contenu' => '<p>Un site vieillissant.</p>']]],
            'status' => 'publiee',
        ]);
    }

    public function test_fiche_projet_avec_client_equipe_outils_et_balisage(): void
    {
        $this->realisation();

        $this->get('/realisations/aquitaine-isol')->assertOk()
            ->assertSee('<h1>Un site pour Aquitaine Isol</h1>', false)
            ->assertSee('<dt>Client</dt><dd>Aquitaine Isol</dd>', false)->assertSee('<dd>2026</dd>', false)
            ->assertSee('aquitaine-isol.fr ↗')->assertSee('Le contexte')
            ->assertSee('<b>Bernard</b><span>Chef de projet</span>', false)->assertSee('<li>Salient</li>', false)
            ->assertSee('"@type":"CreativeWork"', false)->assertSee('"keywords":"Sites web, WordPress, Salient"', false)
            ->assertSee('<link rel="canonical" href="'.url('/realisations/aquitaine-isol').'">', false);
    }

    public function test_textes_du_debut_a_cote_de_l_encadre_en_bref_puis_pleine_largeur(): void
    {
        $this->realisation(['blocks' => [
            ['type' => 'texte', 'data' => ['titre' => 'Le client', 'contenu' => '<p>Un.</p>']],
            ['type' => 'texte', 'data' => ['titre' => 'L\'enjeu', 'contenu' => '<p>Deux.</p>']],
            ['type' => 'texte', 'data' => ['titre' => 'Le résultat', 'contenu' => '<p>Trois.</p>']],
        ]]);

        $html = $this->get('/realisations/aquitaine-isol')->assertOk()->getContent();
        $zone = substr($html, strpos($html, 'lecture-grille'), strpos($html, '</aside>') - strpos($html, 'lecture-grille'));
        $this->assertStringContainsString('Le client', $zone);
        $this->assertStringContainsString('L&#039;enjeu', $zone);
        $this->assertStringNotContainsString('Le résultat', $zone);
        $this->assertStringContainsString('<dt>Client</dt><dd>Aquitaine Isol</dd>', $zone);
        $this->assertStringContainsString('<b>Bernard</b>', $zone);
        $this->assertStringNotContainsString('class="real-meta"', $html);
        $this->assertStringNotContainsString('class="in real-fiche"', $html);

        // Sans texte au début (projet en vitrine), la fiche reste sous le chapô et l'équipe en bas de page.
        $this->realisation(['slug' => 'vitrine', 'blocks' => []]);
        $this->get('/realisations/vitrine')->assertOk()->assertSee('class="real-meta"', false)
            ->assertSee('class="in real-fiche"', false)->assertDontSee('lecture-grille');
    }

    public function test_liste_filtrable_par_service_mises_en_avant_d_abord(): void
    {
        $this->realisation();
        $this->realisation(['title' => 'Popoton', 'slug' => 'popoton', 'services' => ['applis', 'studio'], 'en_avant' => true, 'published_at' => now()->subYear()]);
        $this->realisation(['title' => 'Brouillon', 'slug' => 'brouillon', 'status' => 'brouillon']);

        $html = $this->get('/realisations')->assertOk()->assertSee('<h1>Réalisations</h1>', false)->assertDontSee('Brouillon')->getContent();
        $this->assertLessThan(strpos($html, 'Un site pour Aquitaine Isol'), strpos($html, 'Popoton'), 'la réalisation mise en avant passe devant');
        // Seuls les services employés servent de filtres.
        $this->assertStringContainsString('?service=applis', $html);
        $this->assertStringNotContainsString('Studio graphique</a></li><li><a href="/realisations?service=sites"', $html);

        $this->get('/realisations?service=sites')->assertOk()->assertSee('Un site pour Aquitaine Isol')->assertDontSee('<h3><a href="/realisations/popoton">', false)
            ->assertSee('<meta name="robots" content="noindex', false);
        $this->get('/realisations/brouillon')->assertNotFound();
    }

    public function test_rubrique_desactivee_introuvable_et_absente_de_l_admin(): void
    {
        $this->realisation();
        Setting::put(['realisations_actives' => false]);

        $this->get('/realisations')->assertNotFound();
        $this->get('/realisations/aquitaine-isol')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/realisations');
        $this->actingAs(User::factory()->create());
        $this->assertFalse(RealisationResource::canAccess());
        $this->get('/admin/realisations')->assertForbidden();
    }

    public function test_bloc_dernieres_realisations_et_plan_du_site(): void
    {
        $a = $this->realisation();
        $b = $this->realisation(['title' => 'Popoton', 'slug' => 'popoton', 'services' => ['applis']]);
        Page::create(['title' => 'Agence', 'slug' => 'agence', 'status' => 'publiee', 'blocks' => [
            ['type' => 'dernieres_realisations', 'data' => ['titre' => 'Nos derniers projets', 'nombre' => 3, 'service' => 'applis', 'lien_liste' => true]],
            ['type' => 'dernieres_realisations', 'data' => ['titre' => 'Choix à la main', 'choix' => [(string) $b->id, (string) $a->id], 'lien_liste' => false]],
        ]]);

        $html = $this->get('/agence')->assertOk()->assertSee('Nos derniers projets')->assertSee('href="/realisations?service=applis"', false)->getContent();
        $choix = substr($html, strpos($html, 'Choix à la main'));
        $this->assertLessThan(strpos($choix, 'Un site pour Aquitaine Isol'), strpos($choix, 'Popoton'), 'le choix garde son ordre');

        $this->get('/sitemap.xml')->assertSee(url('/realisations'), false)->assertSee(url('/realisations/popoton'), false);
        // Aucune page indexable (site en démonstration, par exemple) : le plan du site reste valide.
        Page::query()->update(['seo' => ['noindex' => true]]);
        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/realisations/popoton'), false)->assertDontSee(url('/agence'), false);
        $this->artisan('cms:audit-seo')->expectsOutputToContain('/realisations/popoton');
    }

    public function test_admin_apercu_en_direct_de_la_fiche(): void
    {
        $r = $this->realisation();
        $this->actingAs(User::factory()->create());

        $this->get('/admin/realisations')->assertOk()->assertSee('Un site pour Aquitaine Isol');
        $page = Livewire::test(EditRealisation::class, ['record' => $r->id])->set('data.client', 'Client renommé')
            ->call('cmsApercuPage')->effects['returns'][0];

        $this->assertStringContainsString('<dd>Client renommé</dd>', $page['html']);
        $this->assertStringContainsString('data-cms-bloc="0"', $page['html']);
        $this->assertSame('Aquitaine Isol', $r->fresh()->client);
    }
}
