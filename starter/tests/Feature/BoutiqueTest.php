<?php

namespace Tests\Feature;

use Appolo\Cms\Blocks\Produits;
use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Filament\Resources\Produits\Pages\CreateProduit;
use Appolo\Cms\Filament\Resources\Produits\ProduitResource;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Support\Integrations;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Lot B2 de la boutique : catalogue rédigé dans le CMS, prix, stock et abonnements lus dans APPOLO Gestion. */
class BoutiqueTest extends TestCase
{
    use RefreshDatabase;

    private ProduitCategorie $ethylotests;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Cache::flush();
        CatalogueGestion::reinitialiser();
        Setting::put(['boutique_active' => true, 'boutique_url' => 'https://gestion.test/', 'boutique_titre' => 'Boutique']);
        Integrations::enregistrerSecret('boutique_jeton', 'jeton-de-test');
        $this->ethylotests = ProduitCategorie::create(['title' => 'Éthylotests', 'slug' => 'ethylotests', 'chapo' => 'Jetables et électroniques.']);
    }

    /** Réponse de la gestion : son catalogue, puis, au besoin, les réponses suivantes (panne…). */
    private function gestion(...$suivantes): void
    {
        $sequence = Http::sequence()->push($this->catalogue());
        foreach ($suivantes as [$corps, $statut]) {
            $sequence->push($corps, $statut);
        }
        Http::fake(['gestion.test/api/v1/boutique/catalogue' => $sequence]);
    }

    private function catalogue(): array
    {
        return ['products' => [
            ['sku' => 'ETH-01', 'ean' => '3760000000017', 'label' => 'Éthylotest jetable', 'vat_rate' => '20.00', 'pro_price_ht' => '0.85',
                'public_price_ttc' => '1.50', 'pros_only' => false, 'subscription' => null, 'available' => 1200, 'weight_kg' => '0.010'],
            ['sku' => 'KIT-PRO', 'ean' => null, 'label' => 'Kit pro', 'vat_rate' => '20.00', 'pro_price_ht' => '42.00',
                'public_price_ttc' => null, 'pros_only' => true, 'subscription' => null, 'available' => 0, 'weight_kg' => '1'],
            ['sku' => 'BORNE-ABO', 'ean' => null, 'label' => 'Borne ethylia', 'vat_rate' => '20.00', 'pro_price_ht' => '599.00',
                'public_price_ttc' => null, 'pros_only' => true, 'available' => 4, 'weight_kg' => '18',
                'subscription' => ['label' => 'Borne avec abonnement', 'setup_ht' => '599.00', 'setup_ttc' => '718.80', 'monthly_ht' => '49.00', 'monthly_ttc' => '58.80', 'term_months' => 24]],
        ]];
    }

    private function produit(array $attributs = []): Produit
    {
        return Produit::create($attributs + [
            'sku' => 'ETH-01', 'title' => 'Éthylotest jetable NF', 'slug' => 'ethylotest-jetable', 'categorie_id' => $this->ethylotests->id,
            'chapo' => 'Le jetable conforme à la norme NF.', 'caracteristiques' => [['libelle' => 'Norme', 'valeur' => 'NF X 20-702']],
            'status' => 'publiee',
        ]);
    }

    public function test_fiche_produit_avec_prix_public_stock_et_donnees_structurees(): void
    {
        $this->gestion();
        $this->produit();

        $this->get('/boutique/ethylotests/ethylotest-jetable')->assertOk()
            ->assertSee('Éthylotest jetable NF')->assertSee("1,50\u{00A0}€ TTC")->assertSee('En stock')
            ->assertSee('<dt>Norme</dt><dd>NF X 20-702</dd>', false)->assertSee('Référence ETH-01')
            ->assertSee('"@type":"Product"', false)->assertSee('"price":"1.50"', false)->assertSee('"gtin13":"3760000000017"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)->assertDontSee('0,85')->assertSee('href="/contact"', false);
        Http::assertSent(fn (ClientRequest $r) => $r->hasHeader('Authorization', 'Bearer jeton-de-test'));
    }

    public function test_produit_pro_et_borne_avec_abonnement_sans_prix_pro_public(): void
    {
        $this->gestion();
        $this->produit(['sku' => 'KIT-PRO', 'title' => 'Kit pro', 'slug' => 'kit-pro']);
        $this->produit(['sku' => 'BORNE-ABO', 'title' => 'Borne ethylia', 'slug' => 'borne']);

        $this->get('/boutique/ethylotests/kit-pro')->assertOk()->assertSee('Prix réservé aux professionnels')
            ->assertSee('Bientôt disponible')->assertDontSee('42,00')->assertDontSee('"offers"', false);
        $this->get('/boutique/ethylotests/borne')->assertOk()->assertSee('Borne avec abonnement')
            ->assertSee("49\u{00A0}€ HT")->assertSee("599\u{00A0}€ HT à la commande")->assertSee('engagement de 24 mois')
            ->assertDontSee('Prix réservé aux professionnels');
    }

    public function test_abonnement_sans_stock_ni_bouton_ni_souscription(): void
    {
        $catalogue = $this->catalogue();
        $catalogue['products'][2]['available'] = 0;
        Http::fake(['gestion.test/api/v1/boutique/catalogue' => Http::response($catalogue)]);
        $this->produit(['sku' => 'BORNE-ABO', 'title' => 'Borne ethylia', 'slug' => 'borne',
            'formules' => [['titre' => 'Avec abonnement', 'sku' => 'BORNE-ABO', 'points' => '']]]);

        $this->get('/boutique/ethylotests/borne')->assertOk()->assertSee('Bientôt disponible')
            ->assertDontSee('Souscrire')->assertDontSee('<p class="t-petit">Borne avec abonnement</p>', false);
        $this->get('/boutique/abonnement/borne')->assertNotFound();
    }

    public function test_accueil_en_tuiles_atouts_galerie_et_etapes(): void
    {
        $this->gestion();
        $this->produit(['photos' => [901, 902]]);
        $kits = ProduitCategorie::create(['title' => 'Kits', 'slug' => 'kits', 'active' => true, 'ordre' => 2]);
        $this->produit(['sku' => 'BORNE-ABO', 'title' => 'Borne ethylia', 'slug' => 'borne', 'categorie_id' => $kits->id]);
        Setting::put(['boutique_atouts' => "Paiement par carte\n\nLivraison en 48 h"]);

        $this->get('/boutique')->assertOk()->assertSee('class="boutique-tuiles"', false)->assertSee('1 produit')
            ->assertSee('Paiement par carte')->assertSee('Livraison en 48 h')->assertSee('Entreprises')
            ->assertSee('demander un compte pro');
        $this->get('/boutique/ethylotests/ethylotest-jetable')->assertOk()
            ->assertSee('data-voir="1"', false)->assertSee('Photo 2 sur 2')->assertSee('Paiement par carte');
        $this->post('/boutique/panier/ajouter', ['sku' => 'ETH-01']);
        $this->get('/boutique/panier')->assertOk()->assertSee('Étapes de la commande')->assertSee('aria-current="step"', false)
            ->assertSee('Continuer mes achats');
        Setting::put(['boutique_atouts' => '']);
        $this->get('/boutique')->assertDontSee('boutique-atouts');
    }

    public function test_abonnement_sans_engagement(): void
    {
        $catalogue = $this->catalogue();
        $catalogue['products'][2]['subscription']['term_months'] = null;
        Http::fake(['gestion.test/api/v1/boutique/catalogue' => Http::response($catalogue)]);
        $this->produit(['sku' => 'BORNE-ABO', 'title' => 'Borne ethylia', 'slug' => 'borne']);

        $this->get('/boutique/ethylotests/borne')->assertOk()->assertSee('sans engagement, résiliable chaque mois')->assertDontSee('engagement de');
    }

    public function test_seuls_les_produits_publies_et_vendus_par_la_gestion_sont_en_ligne(): void
    {
        $this->gestion();
        $this->produit();
        $this->produit(['sku' => 'ABSENT', 'title' => 'Plus vendu', 'slug' => 'plus-vendu']);
        $this->produit(['sku' => 'KIT-PRO', 'title' => 'Brouillon', 'slug' => 'brouillon', 'status' => 'brouillon']);

        $this->get('/boutique')->assertOk()->assertSee('Éthylotest jetable NF')->assertDontSee('Plus vendu')->assertDontSee('Brouillon');
        $this->get('/boutique/ethylotests')->assertOk()->assertSee('Jetables et électroniques.')->assertSee('Éthylotest jetable NF');
        $this->get('/boutique/ethylotests/plus-vendu')->assertNotFound();
        $this->get('/boutique/ethylotests/brouillon')->assertNotFound();
        $this->get('/boutique/autre/ethylotest-jetable')->assertRedirect('/boutique/ethylotests/ethylotest-jetable');
        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/boutique/ethylotests/ethylotest-jetable'))->assertDontSee('plus-vendu');
    }

    public function test_module_desactive_tout_en_404_et_bloc_vide(): void
    {
        $this->gestion();
        $this->produit();
        Setting::put(['boutique_active' => false]);

        $this->get('/boutique')->assertNotFound();
        $this->get('/boutique/ethylotests/ethylotest-jetable')->assertNotFound();
        $this->assertCount(0, Produits::items(Produits::sample()));
        $this->get('/sitemap.xml')->assertDontSee('/boutique');
    }

    public function test_catalogue_garde_en_copie_et_secours_si_la_gestion_ne_repond_plus(): void
    {
        $this->gestion(['panne', 500]);
        $this->produit();
        $this->get('/boutique/ethylotests/ethylotest-jetable')->assertOk()->assertDontSee('Prix sous réserve');
        CatalogueGestion::reinitialiser();
        $this->get('/boutique/ethylotests/ethylotest-jetable')->assertOk();
        Http::assertSentCount(1);

        // Copie expirée, gestion en panne : la dernière bonne réponse, prix « sous réserve ».
        CatalogueGestion::oublier();
        $this->get('/boutique/ethylotests/ethylotest-jetable')->assertOk()->assertSee("1,50\u{00A0}€ TTC")->assertSee('Prix sous réserve');
    }

    public function test_bloc_produits_par_categorie_ou_choix_dans_une_page(): void
    {
        $this->gestion();
        $this->produit();
        $this->produit(['sku' => 'BORNE-ABO', 'title' => 'Borne ethylia', 'slug' => 'borne', 'en_avant' => true]);

        $this->assertSame(['BORNE-ABO', 'ETH-01'], Produits::items(['nombre' => 3])->pluck('sku')->all());
        $this->assertSame(['ETH-01', 'BORNE-ABO'], Produits::items(['choix' => ['ETH-01', 'BORNE-ABO']])->pluck('sku')->all());

        Page::create(['title' => 'Accueil boutique', 'slug' => 'nos-produits', 'status' => 'publiee',
            'blocks' => [['type' => 'produits', 'data' => ['titre' => 'Nos *produits*', 'categorie' => 'ethylotests', 'nombre' => 3, 'lien_boutique' => true]]]]);
        $this->get('/nos-produits')->assertOk()->assertSee('Borne ethylia')->assertSee('/ mois')->assertSee('href="/boutique/ethylotests"', false);
    }

    public function test_liaison_non_reglee_aucun_produit_et_aucun_appel(): void
    {
        Http::fake();
        Integrations::enregistrerSecret('boutique_jeton', null);
        $this->produit();

        $this->get('/boutique')->assertOk()->assertSee('La boutique ouvre bientôt.');
        Http::assertNothingSent();
    }

    public function test_tester_la_liaison_explique_un_refus(): void
    {
        Http::fake(['gestion.test/*' => Http::sequence()->push(['message' => 'Unauthenticated.'], 401)->push(['message' => 'Forbidden.'], 403)->push($this->catalogue())]);
        $this->assertSame(['ok' => false, 'message' => 'Jeton refusé par la gestion.'], CatalogueGestion::tester());
        $this->assertStringContainsString('Boutique en ligne', CatalogueGestion::tester()['message']);
        $this->assertSame(['ok' => true, 'message' => '3 article(s) en vente dans la gestion.', 'nombre' => 3], CatalogueGestion::tester());
    }

    public function test_admin_cree_une_fiche_a_partir_d_un_article_de_la_gestion(): void
    {
        $this->gestion();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(CreateProduit::class)
            ->fillForm(['sku' => 'BORNE-ABO', 'categorie_id' => $this->ethylotests->id])
            ->assertFormSet(['title' => 'Borne ethylia', 'slug' => 'borne-ethylia'])
            ->fillForm(['status' => 'publiee'])
            ->call('create')->assertHasNoFormErrors();

        $produit = Produit::sole();
        $this->assertSame(['BORNE-ABO', 'borne-ethylia'], [$produit->sku, $produit->slug]);
        $this->assertNotNull($produit->published_at);
        $this->assertStringContainsString('abonnement 49', ProduitResource::resumeGestion('BORNE-ABO'));
        $this->get(ProduitResource::getUrl('index'))->assertOk()->assertSee('Borne ethylia');
    }
}
