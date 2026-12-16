<?php

namespace Tests\Feature;

use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Boutique\CommandesGestion;
use Appolo\Cms\Boutique\Panier;
use Appolo\Cms\Filament\Resources\Commandes\CommandeResource;
use Appolo\Cms\Mail\Boutique\CommandeConfirmee;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Commande;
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
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Lot B4 de la boutique : panier, commande payée par carte via la gestion, borne avec abonnement. */
class PanierTest extends TestCase
{
    use RefreshDatabase;

    private const DEVIS = ['quote' => ['pro' => false, 'lines' => [
        ['sku' => 'ETH-01', 'label' => 'Éthylotest', 'quantity' => 4, 'unit_price_ht' => '1.25', 'unit_price_ttc' => '1.50', 'vat_rate' => '20.00', 'line_total_ht' => '5.00'],
    ], 'goods_ht' => '5.00', 'shipping_ht' => '6.90', 'shipping_note' => 'Franco à 150 € HT', 'total_ht' => '11.90', 'total_vat' => '2.38', 'total_ttc' => '14.28']];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Cache::flush();
        CatalogueGestion::reinitialiser();
        Mail::fake();
        Setting::put(['boutique_active' => true, 'boutique_url' => 'https://gestion.test']);
        Integrations::enregistrerSecret('boutique_jeton', 'jeton-de-test');
        Integrations::enregistrerSecret('boutique_webhook_secret', 'secret-webhook');
        $cat = ProduitCategorie::create(['title' => 'Éthylotests', 'slug' => 'ethylotests']);
        Produit::create(['sku' => 'ETH-01', 'title' => 'Éthylotest jetable', 'slug' => 'ethylotest', 'categorie_id' => $cat->id, 'status' => 'publiee']);
        Produit::create(['sku' => 'KIT-PRO', 'title' => 'Kit pro', 'slug' => 'kit-pro', 'categorie_id' => $cat->id, 'status' => 'publiee']);
        Produit::create(['sku' => 'BORNE-ABO', 'title' => 'Borne ethylia', 'slug' => 'borne', 'categorie_id' => $cat->id, 'status' => 'publiee']);
    }

    /** @param  array<string, mixed>  $autres  réponses de la gestion en plus du catalogue */
    private function gestion(array $autres = [], array $produits = []): void
    {
        Http::fake($autres + ['gestion.test/api/v1/boutique/catalogue' => Http::response(['products' => [
            ...$produits,
            ['sku' => 'ETH-01', 'label' => 'Éthylotest', 'pro_price_ht' => '1.25', 'public_price_ttc' => '1.50', 'subscription' => null, 'available' => 50],
            ['sku' => 'KIT-PRO', 'label' => 'Kit pro', 'pro_price_ht' => '42.00', 'public_price_ttc' => null, 'subscription' => null, 'available' => 5],
            ['sku' => 'BORNE-ABO', 'label' => 'Borne', 'pro_price_ht' => '599.00', 'public_price_ttc' => null, 'available' => 3,
                'subscription' => ['label' => 'Borne avec abonnement', 'setup_ht' => '599.00', 'monthly_ht' => '49.00', 'monthly_ttc' => '58.80', 'term_months' => 24]],
        ]])]);
    }

    private function commande(array $champs = []): array
    {
        return $champs + ['type' => 'particulier', 'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'camille@exemple.fr', 'telephone' => '0600000000',
            'adresse' => '1 rue du Port', 'code_postal' => '64300', 'ville' => 'Orthez', 'cgv' => '1'];
    }

    public function test_ajout_depuis_la_fiche_ouvre_le_tiroir_et_barre_d_achat_mobile(): void
    {
        $this->gestion(['gestion.test/api/v1/boutique/quote' => Http::response(self::DEVIS)], [
            ['sku' => 'ETH-02', 'label' => 'Éthylotest double', 'pro_price_ht' => '2.00', 'public_price_ttc' => '2.40', 'subscription' => null, 'available' => 9],
        ]);
        Produit::create(['sku' => 'ETH-02', 'title' => 'Éthylotest double', 'slug' => 'ethylotest-double', 'categorie_id' => Produit::where('sku', 'ETH-01')->value('categorie_id'), 'status' => 'publiee']);

        // En-tête : panier toujours présent quand la boutique est ouverte, pastille masquée à vide ; tiroir dans la page.
        $this->get('/boutique/ethylotests/ethylotest')->assertOk()
            ->assertSee('data-panier-lien', false)->assertSee('data-panier-nombre hidden', false)
            ->assertSee('id="tiroir-panier"', false)
            ->assertSee('id="fiche-achat-x"', false)->assertSee('form="fiche-achat-x"', false)->assertSee('data-fiche-barre', false);
        // Sans prix public (réservé aux pros) : pas de barre ; borne avec abonnement : la barre remonte à l'offre.
        $this->get('/boutique/ethylotests/kit-pro')->assertDontSee('data-fiche-barre', false);
        $this->get('/boutique/ethylotests/borne')->assertSee('data-fiche-barre', false)->assertSee('href="#offre"', false)->assertDontSee('form="fiche-achat', false);

        $html = $this->postJson('/boutique/panier/ajouter', ['sku' => 'ETH-01', 'quantite' => 4])->assertOk()->assertJson(['nombre' => 4])->json('html');
        $this->assertStringContainsString('Votre panier', $html);
        $this->assertStringContainsString("14,28\u{00A0}€", $html);
        $this->assertStringContainsString('Franco à 150 € HT', $html);
        $this->assertStringContainsString('Éthylotest double', $html, 'suggestion de la même catégorie');
        $this->assertStringNotContainsString('Kit pro', $html, 'jamais un article sans prix public en suggestion');
        $this->assertStringContainsString(route('boutique.commande'), $html);

        // Sans JavaScript : retour au panier comme avant.
        $this->post('/boutique/panier/ajouter', ['sku' => 'ETH-01'])->assertRedirect('/boutique/panier');
    }

    public function test_entete_sur_fond_sombre(): void
    {
        $this->gestion();
        $this->get('/boutique')->assertDontSee('class="site-h sombre"', false);
        Setting::put(['entete_sombre' => true]);
        $this->get('/boutique')->assertSee('class="site-h sombre"', false)->assertSee('boutique-tete b"', false);
    }

    public function test_ajout_au_panier_puis_prix_de_la_gestion(): void
    {
        $this->gestion(['gestion.test/api/v1/boutique/quote' => Http::response(self::DEVIS)]);

        $this->get('/boutique/ethylotests/ethylotest')->assertSee('Ajouter au panier');
        $this->get('/boutique/ethylotests/kit-pro')->assertDontSee('Ajouter au panier');
        $this->get('/boutique/ethylotests/borne')->assertSee('href="'.route('boutique.abonnement', 'borne').'"', false)->assertDontSee('Ajouter au panier');

        $this->post('/boutique/panier/ajouter', ['sku' => 'ETH-01', 'quantite' => 4])->assertRedirect('/boutique/panier');
        $this->post('/boutique/panier/ajouter', ['sku' => 'KIT-PRO'])->assertNotFound();
        $this->post('/boutique/panier/ajouter', ['sku' => 'BORNE-ABO'])->assertNotFound();

        $this->get('/boutique/panier')->assertOk()->assertSee('Éthylotest jetable')->assertSee("14,28\u{00A0}€")->assertSee("6,90\u{00A0}€")->assertSee('Franco à 150 € HT');
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/quote') && $r['items'] === [['sku' => 'ETH-01', 'quantity' => 4]] && ! isset($r['account_id']));
        $this->get('/boutique/ethylotests')->assertSee('Panier (4)');

        $this->post('/boutique/panier', ['quantites' => ['ETH-01' => 0]])->assertRedirect('/boutique/panier');
        $this->get('/boutique/panier')->assertSee('Votre panier est vide.');
    }

    public function test_refus_de_la_gestion_montre_au_visiteur(): void
    {
        $this->gestion(['gestion.test/api/v1/boutique/quote' => Http::response(['message' => 'x', 'errors' => ['items.0.quantity' => ['Stock insuffisant pour ETH-01 (50 disponibles).']]], 422)]);
        $this->post('/boutique/panier/ajouter', ['sku' => 'ETH-01', 'quantite' => 80]);
        $this->get('/boutique/panier')->assertOk()->assertSee('Stock insuffisant pour ETH-01 (50 disponibles).')->assertDontSee('href="'.route('boutique.commande').'"', false);
    }

    public function test_commande_d_un_particulier_vers_stripe_puis_confirmee_au_retour(): void
    {
        $lectures = 0;
        $this->gestion(['gestion.test/api/v1/boutique/*' => function (ClientRequest $r) use (&$lectures) {
            return match (true) {
                str_ends_with($r->url(), '/catalogue') => null,
                str_ends_with($r->url(), '/quote') => Http::response(self::DEVIS),
                str_ends_with($r->url(), '/checkout') => Http::response(['checkout' => ['url' => 'https://checkout.stripe.com/c/pay/cs_test', 'amount_ttc' => '14.28']], 201),
                $lectures++ === 0 => Http::response(['order' => ['id' => 'x', 'status' => 'pending', 'amount_ttc' => '14.28', 'order' => null]]),
                default => Http::response(['order' => ['id' => 'x', 'status' => 'completed', 'amount_ttc' => '14.28', 'order' => ['reference' => 'VD-2026-0042']]]),
            };
        }]);
        $this->post('/boutique/panier/ajouter', ['sku' => 'ETH-01', 'quantite' => 4]);
        $this->get('/boutique/commande')->assertOk()->assertSee('Payer par carte')->assertSee('rétractation de 14 jours')->assertSee('href="/confidentialite"', false);

        $this->post('/boutique/commande', $this->commande(['cgv' => null]))->assertSessionHasErrors('cgv');
        $this->post('/boutique/commande', $this->commande())->assertRedirect('https://checkout.stripe.com/c/pay/cs_test');

        $commande = Commande::sole();
        $this->assertSame([Commande::A_PAYER, '14.28', 'camille@exemple.fr', 'Éthylotest jetable'], [$commande->statut, $commande->montant_ttc, $commande->email, $commande->lignes[0]['label']]);
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/orders/'.$commande->numero.'/checkout')
            && $r['customer']['external_id'] === CommandesGestion::identifiantVisiteur('camille@exemple.fr', null) && $r['customer']['name'] === 'Camille Martin'
            && ! isset($r['customer']['siret']) && $r['delivery']['address_line1'] === '1 rue du Port' && $r['delivery']['postal_code'] === '64300'
            && $r['success_url'] === route('boutique.suivi', $commande->numero) && ! isset($r['account_id']));

        $this->get('/boutique/commande/'.$commande->numero)->assertOk()->assertSee('Paiement en cours de confirmation')->assertSee('http-equiv="refresh"', false);
        $this->get('/boutique/commande/'.$commande->numero)->assertOk()->assertSee('Paiement reçu')->assertSee("14,28\u{00A0}€");
        $this->assertSame(['payee', 'VD-2026-0042'], [$commande->refresh()->statut, $commande->reference]);
        Mail::assertSent(CommandeConfirmee::class, 1);
        $this->get('/boutique/panier')->assertSee('Votre panier est vide.');
    }

    public function test_suivi_d_une_commande_d_un_autre_visiteur_introuvable(): void
    {
        $commande = Commande::create(['email' => 'a@a.fr', 'nom' => 'A', 'lignes' => []]);
        $this->get('/boutique/commande/'.$commande->numero)->assertNotFound();
    }

    public function test_webhook_order_created_confirme_une_seule_fois(): void
    {
        $commande = Commande::create(['email' => 'a@a.fr', 'nom' => 'A', 'lignes' => [['sku' => 'ETH-01', 'quantity' => 2]]]);
        $envoyer = function (string $id) use ($commande) {
            $json = json_encode(['id' => $id, 'event' => 'order.created', 'order' => ['id' => $commande->numero, 'status' => 'completed', 'amount_ttc' => '30.00', 'order' => ['reference' => 'VD-1']]]);
            $t = time();

            return $this->call('POST', '/_cms/boutique/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_APPOLO_TIMESTAMP' => (string) $t,
                'HTTP_X_APPOLO_SIGNATURE' => 'sha256='.hash_hmac('sha256', $t.'.'.$json, 'secret-webhook')], $json);
        };
        $envoyer('evt-a')->assertOk();
        $envoyer('evt-b')->assertOk();
        $this->assertSame(['payee', '30.00', 'VD-1'], [$commande->refresh()->statut, $commande->montant_ttc, $commande->reference]);
        Mail::assertSent(CommandeConfirmee::class, 1);
    }

    public function test_compte_pro_commande_a_son_nom_aux_prix_pros(): void
    {
        $client = ClientBoutique::create(['email' => 'pro@garage.fr', 'password' => 'mot de passe solide', 'societe' => 'Garage Martin', 'siret' => '12345678900012', 'statut' => 'accepted']);
        $this->gestion([
            'gestion.test/api/v1/boutique/quote' => Http::response(['quote' => ['pro' => true] + self::DEVIS['quote']]),
            'gestion.test/api/v1/boutique/orders/*/checkout' => Http::response(['checkout' => ['url' => 'https://checkout.stripe.com/c/pay/cs_pro', 'amount_ttc' => '60.00']], 201),
        ]);
        $this->actingAs($client, 'boutique');
        $this->post('/boutique/panier/ajouter', ['sku' => 'KIT-PRO'])->assertRedirect('/boutique/panier');
        $this->get('/boutique/panier')->assertSee('Prix pros HT.');
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/quote') && $r['account_id'] === $client->cle);
        $this->get('/boutique/commande')->assertSee('Garage Martin')->assertDontSee('Adresse de facturation');

        $this->post('/boutique/commande', ['cgv' => '1'])->assertSessionHasErrors(['livraison_adresse', 'livraison_code_postal']);
        $this->post('/boutique/commande', ['cgv' => '1', 'livraison_nom' => 'Garage Martin', 'livraison_adresse' => 'ZA du Pont', 'livraison_code_postal' => '97100', 'livraison_ville' => 'Basse-Terre'])
            ->assertSessionHasErrors('livraison_code_postal');
        $this->post('/boutique/commande', ['cgv' => '1', 'livraison_nom' => 'Garage Martin', 'livraison_adresse' => 'ZA du Pont', 'livraison_code_postal' => '64300', 'livraison_ville' => 'Orthez'])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_pro');
        $commande = Commande::sole();
        $this->assertSame($client->id, $commande->client_id);
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/checkout') && $r['account_id'] === $client->cle && ! isset($r['customer']) && $r['delivery']['name'] === 'Garage Martin');
        $this->get('/boutique/commande/'.$commande->numero)->assertOk();
    }

    public function test_paiement_indisponible_rien_n_est_garde(): void
    {
        $this->gestion([
            'gestion.test/api/v1/boutique/quote' => Http::response(self::DEVIS),
            'gestion.test/api/v1/boutique/orders/*/checkout' => Http::response(['error' => 'Paiement en ligne non configuré.'], 503),
        ]);
        $this->post('/boutique/panier/ajouter', ['sku' => 'ETH-01']);
        $this->from('/boutique/commande')->post('/boutique/commande', $this->commande())->assertRedirect('/boutique/commande')->assertSessionHasErrors('gestion');
        $this->assertSame(0, Commande::count());
    }

    public function test_borne_avec_abonnement_reservee_aux_entreprises(): void
    {
        $this->gestion([
            'gestion.test/api/v1/boutique/subscriptions/*/checkout' => Http::response(['checkout' => ['url' => 'https://checkout.stripe.com/c/pay/cs_abo', 'amount_ttc' => '795.36']], 201),
            'gestion.test/api/v1/boutique/subscriptions/*' => Http::response(['subscription' => ['id' => 'x', 'status' => 'completed', 'order' => ['reference' => 'VD-9']]]),
        ]);
        $this->get('/boutique/abonnement/ethylotest')->assertNotFound();
        $this->get('/boutique/abonnement/borne')->assertOk()->assertSee("49\u{00A0}€ HT")->assertSee('engagé 24 mois');

        $champs = ['siret' => '123 456 789 00012', 'societe' => 'Garage Martin', 'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'c@garage.fr', 'telephone' => '0600000000',
            'livraison_nom' => 'Garage Martin', 'livraison_adresse' => '1 rue du Port', 'livraison_code_postal' => '64300', 'livraison_ville' => 'Orthez', 'cgv' => '1'];
        $this->post('/boutique/abonnement/borne', $champs)->assertSessionHasErrors('engagement');
        $this->post('/boutique/abonnement/borne', ['siret' => ''] + $champs + ['engagement' => '1'])->assertSessionHasErrors('siret');
        $this->post('/boutique/abonnement/borne', $champs + ['engagement' => '1'])->assertRedirect('https://checkout.stripe.com/c/pay/cs_abo');

        $commande = Commande::sole();
        $this->assertSame([Commande::ABONNEMENT, 'BORNE-ABO'], [$commande->type, $commande->lignes[0]['sku']]);
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/subscriptions/'.$commande->numero.'/checkout') && $r['sku'] === 'BORNE-ABO'
            && $r['customer']['siret'] === '12345678900012' && $r['customer']['company_name'] === 'Garage Martin' && $r['delivery']['city'] === 'Orthez');
        $this->get('/boutique/commande/'.$commande->numero)->assertOk()->assertSee('Abonnement souscrit.');
        Mail::assertSent(CommandeConfirmee::class);
    }

    public function test_fiche_a_deux_formules_et_pack_vendu_aux_entreprises_avec_siret(): void
    {
        $pack = ['sku' => 'BORNE-PACK', 'label' => 'Pack borne', 'pro_price_ht' => '1399.00', 'public_price_ttc' => null, 'business_only' => true, 'subscription' => null, 'available' => 4];
        $devis = ['quote' => ['pro' => false, 'lines' => [
            ['sku' => 'BORNE-PACK', 'label' => 'Pack borne', 'quantity' => 1, 'unit_price_ht' => '1399.00000', 'unit_price_ttc' => '1678.80', 'vat_rate' => '20.00', 'line_total_ht' => '1399.00'],
        ], 'goods_ht' => '1399.00', 'shipping_ht' => '0.00', 'shipping_note' => '', 'total_ht' => '1399.00', 'total_vat' => '279.80', 'total_ttc' => '1678.80']];
        $this->gestion([
            'gestion.test/api/v1/boutique/quote' => Http::response($devis),
            'gestion.test/api/v1/boutique/orders/*/checkout' => Http::response(['checkout' => ['url' => 'https://checkout.stripe.com/c/pay/cs_pack', 'amount_ttc' => '1678.80']], 201),
        ], [$pack]);
        Produit::where('sku', 'BORNE-ABO')->update(['marque' => 'ethylia', 'formules' => json_encode([
            ['titre' => 'Abonnement', 'sku' => 'BORNE-ABO', 'points' => "Étalonnage annuel inclus\n500 embouts"],
            ['titre' => 'Achat', 'sku' => 'BORNE-PACK', 'points' => 'Sans forfait'],
            ['titre' => 'Inconnue', 'sku' => 'NULLE-PART', 'points' => ''],
        ])]);

        // Les deux formules côte à côte, prix HT du pack public, la formule inconnue de la gestion absente.
        $this->get('/boutique/ethylotests/borne')->assertOk()
            ->assertSeeInOrder(['Choisir ma formule', 'Choisissez votre formule', 'Abonnement', "49\u{00A0}€ HT", 'Souscrire', 'Étalonnage annuel inclus', 'Achat', "1\u{202F}399\u{00A0}€ HT", 'Réservé aux entreprises', 'value="BORNE-PACK"'], false)
            ->assertDontSee('Inconnue')->assertSee('"brand":{"@type":"Brand","name":"ethylia"}', false);

        $this->post('/boutique/panier/ajouter', ['sku' => 'BORNE-PACK'])->assertRedirect('/boutique/panier');
        $this->get('/boutique/panier')->assertOk()->assertSee('Borne ethylia · Achat')->assertSee('SIRET demandé à la commande');
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/quote') && $r['business'] === true);
        $this->get('/boutique/ethylotests')->assertSee('data-panier-lien', false)->assertDontSee('data-panier-nombre hidden', false);

        // Pas de choix « particulier » : raison sociale et SIRET exigés.
        $this->get('/boutique/commande')->assertOk()->assertDontSee('en tant que particulier')->assertDontSee('rétractation de 14 jours');
        $this->post('/boutique/commande', $this->commande(['type' => 'particulier']))->assertSessionHasErrors(['siret', 'societe']);
        $this->post('/boutique/commande', $this->commande(['type' => 'particulier', 'societe' => 'Bar du Port', 'siret' => '123 456 789 00012']))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_pack');
        $commande = Commande::sole();
        $this->assertSame('Borne ethylia · Achat', $commande->lignes[0]['label']);
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/checkout') && $r['customer']['siret'] === '12345678900012' && $r['customer']['company_name'] === 'Bar du Port');

        // Abonnement d'une formule : souscrit sur la même fiche.
        $this->get('/boutique/abonnement/borne?formule=BORNE-PACK')->assertNotFound();
        $this->get('/boutique/abonnement/borne?formule=BORNE-ABO')->assertOk()->assertSee('Souscrire : Borne ethylia · Abonnement');
    }

    public function test_lot_vendu_par_carton_avec_prix_a_l_unite(): void
    {
        $this->gestion();
        Produit::where('sku', 'ETH-01')->update(['conditionnement' => 30, 'unite' => 'éthylotests']);
        $this->get('/boutique/ethylotests/ethylotest')->assertOk()->assertSee('Lot de 30 éthylotests · soit')->assertSee("0,05\u{00A0}€ TTC l'unité");
        $this->get('/boutique/ethylotests')->assertOk()->assertSee("soit 0,05\u{00A0}€ TTC l'unité");
    }

    public function test_commandes_abandonnees_effacees_apres_trente_jours(): void
    {
        $vieille = Commande::create(['email' => 'a@a.fr', 'nom' => 'A', 'lignes' => []]);
        $payee = Commande::create(['email' => 'b@b.fr', 'nom' => 'B', 'lignes' => [], 'statut' => Commande::PAYEE]);
        Commande::query()->update(['created_at' => now()->subDays(31)]);
        $this->artisan('model:prune', ['--model' => [Commande::class]]);
        $this->assertSame([$payee->id], Commande::pluck('id')->all());
        $this->assertNull(Commande::find($vieille->id));
    }

    public function test_admin_liste_les_commandes(): void
    {
        Commande::create(['email' => 'a@a.fr', 'nom' => 'Camille Martin', 'lignes' => [], 'montant_ttc' => '14.28']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(CommandeResource::getUrl('index'))->assertOk()->assertSee('Camille Martin')->assertSee('À payer');
    }

    public function test_panier_vide_et_petites_pages_centrees(): void
    {
        $this->gestion();
        $this->get('/boutique/panier')->assertOk()->assertSee('class="panier-vide"', false)->assertSee('Votre panier est vide.');
        $this->get('/espace-pro/mot-de-passe')->assertOk()->assertSee('ep-centre', false);
    }

    public function test_option_cochee_avec_l_abonnement_ou_l_achat(): void
    {
        $this->gestion([
            'gestion.test/api/v1/boutique/quote' => Http::response(self::DEVIS),
            'gestion.test/api/v1/boutique/subscriptions/*/checkout' => Http::response(['checkout' => ['url' => 'https://checkout.stripe.com/c/pay/cs_abo', 'amount_ttc' => '950.16']], 201),
        ], [
            ['sku' => 'TROLEY', 'label' => 'Troley', 'pro_price_ht' => '129.00', 'public_price_ttc' => null, 'business_only' => true, 'subscription' => null, 'available' => 4],
            ['sku' => 'NON-VENDU', 'label' => 'Rupture', 'pro_price_ht' => '10.00', 'public_price_ttc' => '12.00', 'subscription' => null, 'available' => 0],
        ]);
        Produit::where('sku', 'BORNE-ABO')->update(['formules' => json_encode([['titre' => 'Abonnement', 'sku' => 'BORNE-ABO', 'points' => '']]), 'options' => json_encode([
            ['titre' => 'Option terrain', 'sku' => 'TROLEY', 'description' => 'Pied pliant et sac à roulettes, à la place du support mural.'],
            ['titre' => 'En rupture', 'sku' => 'NON-VENDU', 'description' => ''],
        ])]);

        // Fiche : case dans la formule, prix HT de la gestion ; option indisponible absente.
        $this->get('/boutique/ethylotests/borne')->assertOk()
            ->assertSee('name="options[]" value="TROLEY"', false)->assertSee("+ 129\u{00A0}€ HT")->assertDontSee('En rupture')
            ->assertSee('data-options-bande hidden', false)->assertSee('data-option-globale', false);
        $this->get('/boutique/abonnement/borne?options[]=TROLEY')->assertOk()->assertSee('value="TROLEY" checked', false)->assertSee('Option terrain');

        $champs = ['siret' => '12345678900012', 'societe' => 'Prévention 64', 'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'c@prev.fr', 'telephone' => '0600000000',
            'livraison_nom' => 'Prévention 64', 'livraison_adresse' => '1 rue du Port', 'livraison_code_postal' => '64300', 'livraison_ville' => 'Orthez', 'cgv' => '1', 'engagement' => '1'];
        $this->post('/boutique/abonnement/borne', $champs + ['options' => ['TROLEY', 'INCONNU']])->assertRedirect('https://checkout.stripe.com/c/pay/cs_abo');
        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/checkout') && $r['options'] === ['TROLEY']);
        $this->assertSame(['BORNE-ABO', 'TROLEY'], array_column(Commande::sole()->lignes, 'sku'));

        // Achat : l'option rejoint le panier avec l'article, une par article.
        $this->post('/boutique/panier/ajouter', ['sku' => 'ETH-01', 'quantite' => 2])->assertRedirect();
        $this->assertArrayNotHasKey('TROLEY', Panier::lignes(), 'option d\'une autre fiche ignorée');
    }
}
