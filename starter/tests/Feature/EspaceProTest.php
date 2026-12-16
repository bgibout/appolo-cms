<?php

namespace Tests\Feature;

use Appolo\Cms\Blocks\Produits;
use Appolo\Cms\Boutique\CatalogueGestion;
use Appolo\Cms\Boutique\Panier;
use Appolo\Cms\Filament\Resources\ClientsBoutique\ClientBoutiqueResource;
use Appolo\Cms\Filament\Resources\ClientsBoutique\Pages\ListClientsBoutique;
use Appolo\Cms\Mail\Boutique\CompteDecide;
use Appolo\Cms\Mail\Boutique\DemandeEnregistree;
use Appolo\Cms\Mail\Boutique\MotDePasse;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Support\AntiSpam;
use Appolo\Cms\Support\Integrations;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Lot B3 de la boutique : comptes pros validés par APPOLO Gestion, espace pro, prix pros. */
class EspaceProTest extends TestCase
{
    use RefreshDatabase;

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
    }

    private function client(array $attributs = []): ClientBoutique
    {
        return ClientBoutique::create($attributs + ['email' => 'achats@garage.fr', 'password' => 'un mot de passe solide', 'societe' => 'Garage Martin',
            'siret' => '12345678900012', 'prenom' => 'Camille', 'nom' => 'Martin', 'statut' => ClientBoutique::ACCEPTED]);
    }

    private function demande(array $champs = []): array
    {
        return $champs + ['jeton' => AntiSpam::jeton(time() - 30), 'siret' => '123 456 789 00012', 'societe' => 'Garage Martin', 'prenom' => 'Camille', 'nom' => 'Martin',
            'email' => 'Achats@Garage.fr', 'telephone' => '05 59 00 00 00', 'activite' => 'Garage', 'password' => 'un mot de passe solide',
            'password_confirmation' => 'un mot de passe solide', 'consentement' => '1'];
    }

    private function webhook(array $corps, ?int $horodatage = null, string $secret = 'secret-webhook')
    {
        $json = json_encode($corps);
        $horodatage ??= time();

        return $this->call('POST', '/_cms/boutique/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_APPOLO_TIMESTAMP' => (string) $horodatage,
            'HTTP_X_APPOLO_SIGNATURE' => 'sha256='.hash_hmac('sha256', $horodatage.'.'.$json, $secret),
        ], $json);
    }

    public function test_demande_de_compte_part_dans_la_gestion_et_connecte_le_client(): void
    {
        Http::fake(['gestion.test/api/v1/boutique/accounts/*' => Http::response(['account' => ['status' => 'pending']], 201)]);

        $this->post('/espace-pro/demande', $this->demande())->assertRedirect('/espace-pro');

        $client = ClientBoutique::sole();
        $this->assertSame(['achats@garage.fr', '12345678900012', ClientBoutique::PENDING], [$client->email, $client->siret, $client->statut]);
        $this->assertAuthenticatedAs($client, 'boutique');
        Http::assertSent(fn (ClientRequest $r) => $r->method() === 'PUT' && $r->url() === 'https://gestion.test/api/v1/boutique/accounts/'.$client->cle
            && $r['siret'] === '12345678900012' && $r['name'] === 'Garage Martin' && $r['email'] === 'achats@garage.fr' && ! isset($r['password']));
        Mail::assertSent(DemandeEnregistree::class, fn ($m) => $m->hasTo('achats@garage.fr'));
        $this->get('/espace-pro')->assertOk()->assertSee('Demande en cours de validation')->assertSee('noindex', false);
    }

    public function test_siret_refuse_par_la_gestion_rien_n_est_cree(): void
    {
        Http::fake(['gestion.test/*' => Http::response(['message' => 'Invalide', 'errors' => ['siret' => ['Établissement fermé dans SIRENE.']]], 422)]);

        $this->from('/espace-pro/demande')->post('/espace-pro/demande', $this->demande())
            ->assertRedirect('/espace-pro/demande')->assertSessionHasErrors(['siret' => 'Établissement fermé dans SIRENE.']);
        $this->assertSame(0, ClientBoutique::count());
        $this->assertGuest('boutique');
    }

    public function test_gestion_injoignable_ou_robot_rien_n_est_cree(): void
    {
        Http::fake(['gestion.test/*' => Http::response('panne', 500)]);
        $this->post('/espace-pro/demande', $this->demande())->assertSessionHasErrors('siret');
        $this->post('/espace-pro/demande', $this->demande(['site_web' => 'http://spam']))->assertRedirect('/espace-pro/connexion');
        $this->assertSame(0, ClientBoutique::count());
    }

    public function test_adresse_deja_connue_refusee_sans_appel(): void
    {
        Http::fake();
        $this->client();
        $this->post('/espace-pro/demande', $this->demande())->assertSessionHasErrors('email');
        Http::assertNothingSent();
    }

    public function test_webhook_signe_ouvre_le_compte_et_previent_le_client(): void
    {
        $client = $this->client(['statut' => ClientBoutique::PENDING]);
        $corps = ['id' => 'evt-1', 'event' => 'account.accepted', 'account' => ['id' => $client->cle, 'status' => 'accepted']];

        $this->webhook($corps, secret: 'mauvais')->assertUnauthorized();
        $this->webhook($corps, time() - 600)->assertUnauthorized();
        $this->webhook($corps)->assertOk();
        $this->webhook($corps)->assertOk()->assertJson(['deja' => true]);

        $this->assertTrue($client->refresh()->estPro());
        Mail::assertSent(CompteDecide::class, 1);

        $autre = $this->client(['email' => 'b@b.fr', 'statut' => ClientBoutique::PENDING]);
        $this->webhook(['id' => 'evt-2', 'event' => 'account.refused', 'account' => ['id' => $autre->cle, 'status' => 'refused', 'note' => 'Activité hors cible.']])->assertOk();
        $this->assertSame([ClientBoutique::REFUSED, 'Activité hors cible.'], [$autre->refresh()->statut, $autre->note]);
        $this->actingAs($autre, 'boutique')->get('/espace-pro')->assertOk()->assertSee('Activité hors cible.');
    }

    public function test_connexion_et_deconnexion(): void
    {
        $this->client();
        $this->post('/espace-pro/connexion', ['email' => 'achats@garage.fr', 'password' => 'mauvais'])->assertSessionHasErrors('email');
        $this->assertGuest('boutique');
        $this->post('/espace-pro/connexion', ['email' => 'ACHATS@garage.fr', 'password' => 'un mot de passe solide'])->assertRedirect('/espace-pro');
        $this->assertAuthenticated('boutique');
        $this->assertGuest('web');
        $this->post('/espace-pro/deconnexion')->assertRedirect('/boutique');
        $this->assertGuest('boutique');
    }

    public function test_compte_pro_voit_ses_commandes_et_telecharge_sa_facture(): void
    {
        $client = $this->client();
        Http::fake([
            'gestion.test/api/v1/boutique/accounts/*/orders' => Http::response(['orders' => [
                ['reference' => 'CMD-0042', 'status' => 'shipped', 'order_date' => '2026-12-10', 'carrier' => 'Colissimo', 'tracking_number' => '6A123', 'total_ttc' => '118.80', 'invoice' => ['number' => 'FA-2026-00042']],
                ['reference' => 'CMD-0043', 'status' => 'received', 'order_date' => '2026-12-14', 'total_ttc' => '24.00', 'invoice' => null],
            ]]),
            'gestion.test/api/v1/boutique/orders/CMD-0042/invoice.pdf' => Http::response('%PDF-1.7 facture', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $this->actingAs($client, 'boutique')->get('/espace-pro')->assertOk()->assertSee('Compte pro ouvert')
            ->assertSee('CMD-0042')->assertSee('Expédiée')->assertSee('Colissimo 6A123')->assertSee("118,80\u{00A0}€")->assertSee('FA-2026-00042');
        $this->get('/espace-pro/factures/CMD-0042')->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="FA-2026-00042.pdf"');
        $this->get('/espace-pro/factures/CMD-0043')->assertNotFound();
        $this->get('/espace-pro/factures/CMD-9999')->assertNotFound();
        $this->post('/espace-pro/deconnexion');
        $this->get('/espace-pro/factures/CMD-0042')->assertNotFound();
    }

    public function test_prix_pro_seulement_pour_un_compte_valide_connecte(): void
    {
        Http::fake(['gestion.test/api/v1/boutique/catalogue' => Http::response(['products' => [
            ['sku' => 'KIT-PRO', 'label' => 'Kit pro', 'pro_price_ht' => '42.00', 'public_price_ttc' => null, 'subscription' => null, 'available' => 3],
            ['sku' => 'ETH-01', 'label' => 'Éthylotest', 'pro_price_ht' => '0.85', 'public_price_ttc' => '1.50', 'subscription' => null, 'available' => 3],
        ]])]);
        $cat = ProduitCategorie::create(['title' => 'Kits', 'slug' => 'kits']);
        Produit::create(['sku' => 'KIT-PRO', 'title' => 'Kit pro', 'slug' => 'kit-pro', 'categorie_id' => $cat->id, 'status' => 'publiee']);
        Produit::create(['sku' => 'ETH-01', 'title' => 'Éthylotest', 'slug' => 'ethylotest', 'categorie_id' => $cat->id, 'status' => 'publiee']);

        $this->get('/boutique/kits/kit-pro')->assertOk()->assertDontSee('42,00')->assertSee('Prix réservé aux professionnels')->assertSee('Demander un compte pro');
        $this->actingAs($this->client(['statut' => ClientBoutique::PENDING]), 'boutique')
            ->get('/boutique/kits/kit-pro')->assertDontSee("42\u{00A0}€ HT")->assertSee('compte en cours de validation');
        $this->actingAs($this->client(['email' => 'pro@pro.fr']), 'boutique');
        $this->get('/boutique/kits/kit-pro')->assertSee("42\u{00A0}€ HT")->assertDontSee('Prix réservé aux professionnels')->assertDontSee('"offers"', false);
        $this->get('/boutique/kits/ethylotest')->assertSee("0,85\u{00A0}€ HT")->assertSee("prix public 1,50\u{00A0}€ TTC")->assertSee('"price":"1.50"', false);
        $this->get('/boutique/kits')->assertSee("0,85\u{00A0}€ HT");
    }

    public function test_mot_de_passe_oublie_puis_nouveau(): void
    {
        $client = $this->client();
        $this->post('/espace-pro/mot-de-passe', ['email' => 'inconnu@nulle.part'])->assertSessionHas('statut');
        Mail::assertNothingSent();
        $this->post('/espace-pro/mot-de-passe', ['email' => 'achats@garage.fr'])->assertSessionHas('statut');
        $jeton = null;
        Mail::assertSent(MotDePasse::class, function (MotDePasse $m) use (&$jeton) {
            $jeton = $m->jeton;

            return $m->hasTo('achats@garage.fr');
        });

        $this->get('/espace-pro/mot-de-passe/'.$jeton.'?email=achats@garage.fr')->assertOk()->assertSee('value="achats@garage.fr"', false);
        $this->post('/espace-pro/nouveau-mot-de-passe', ['jeton' => 'faux', 'email' => 'achats@garage.fr', 'password' => 'nouveau mot de passe', 'password_confirmation' => 'nouveau mot de passe'])->assertSessionHasErrors('email');
        $this->post('/espace-pro/nouveau-mot-de-passe', ['jeton' => $jeton, 'email' => 'achats@garage.fr', 'password' => 'nouveau mot de passe', 'password_confirmation' => 'nouveau mot de passe'])
            ->assertRedirect('/espace-pro/connexion');
        $this->post('/espace-pro/connexion', ['email' => 'achats@garage.fr', 'password' => 'nouveau mot de passe'])->assertRedirect('/espace-pro');
        $this->assertAuthenticatedAs($client->refresh(), 'boutique');
    }

    public function test_siret_cherche_dans_sirene_pour_preremplir(): void
    {
        Http::fake(['gestion.test/api/v1/boutique/siret/12345678900012' => Http::response(['establishment' => ['siret' => '12345678900012', 'name' => 'GARAGE MARTIN', 'city' => 'Orthez', 'vat_number' => 'FR00', 'active' => true]]),
            'gestion.test/*' => Http::response([], 404)]);
        $this->getJson('/espace-pro/siret/12345678900012')->assertOk()->assertJsonPath('etablissement.name', 'GARAGE MARTIN')->assertJsonMissingPath('etablissement.vat_number');
        $this->getJson('/espace-pro/siret/98765432100011')->assertNotFound();
    }

    public function test_module_desactive_espace_pro_en_404(): void
    {
        Setting::put(['boutique_active' => false]);
        $this->get('/espace-pro/connexion')->assertNotFound();
        $this->get('/espace-pro')->assertNotFound();
        $this->webhook(['id' => 'x', 'event' => 'account.accepted'])->assertNotFound();
    }

    public function test_admin_liste_et_relit_les_comptes(): void
    {
        $client = $this->client(['statut' => ClientBoutique::PENDING]);
        Http::fake(['gestion.test/*' => Http::response(['account' => ['id' => $client->cle, 'status' => 'accepted']])]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(ClientBoutiqueResource::getUrl('index'))->assertOk()->assertSee('Garage Martin')->assertSee('À valider');
        Livewire::test(ListClientsBoutique::class)
            ->callTableAction('relire', $client);
        $this->assertTrue($client->refresh()->estPro());
    }

    /** Refonte R2-R4 : catégories réservées aux pros, offre d'un produit dans une page, recommande, vitrine de l'espace pro. */
    private function catalogueRefonte(): void
    {
        Http::fake([
            'gestion.test/api/v1/boutique/catalogue' => Http::response(['products' => [
                ['sku' => 'VERRE-1', 'label' => 'Capot de verre', 'pro_price_ht' => '3.00', 'public_price_ttc' => '4.90', 'subscription' => null, 'available' => 40],
                ['sku' => 'PRES-30', 'label' => 'Présentoir', 'pro_price_ht' => '60.00', 'public_price_ttc' => null, 'subscription' => null, 'available' => 8],
            ]]),
            'gestion.test/api/v1/boutique/accounts/*/orders' => Http::response(['orders' => [
                ['reference' => 'CMD-0007', 'status' => 'shipped', 'order_date' => '2026-12-01', 'total_ttc' => '216.00', 'invoice' => null,
                    'lines' => [['sku' => 'PRES-30', 'label' => 'Présentoir', 'quantity' => 3, 'unit_price_ht' => '60.00', 'line_total_ht' => '180.00'], ['sku' => 'ANCIEN', 'label' => 'Retiré', 'quantity' => 1]]],
            ]]),
        ]);
        $public = ProduitCategorie::create(['title' => 'Protéger mon verre', 'slug' => 'proteger-mon-verre', 'ordre' => 1]);
        $pros = ProduitCategorie::create(['title' => 'Présentoirs', 'slug' => 'presentoirs', 'ordre' => 2, 'pros' => true]);
        Produit::create(['sku' => 'VERRE-1', 'title' => 'Capot de verre', 'slug' => 'capot', 'categorie_id' => $public->id, 'status' => 'publiee']);
        Produit::create(['sku' => 'PRES-30', 'title' => 'Présentoir de comptoir', 'slug' => 'presentoir', 'categorie_id' => $pros->id, 'status' => 'publiee']);
    }

    public function test_categorie_reservee_aux_pros_absente_de_la_boutique_publique(): void
    {
        $this->catalogueRefonte();
        Setting::put(['espace_pro_avantages' => "Prix négociés : vos prix HT dès la connexion\nRecommande en un clic"]);

        $this->get('/boutique')->assertOk()->assertSee('Protéger mon verre')->assertDontSee('Présentoir de comptoir');
        $this->assertSame(['VERRE-1'], Produits::items(['nombre' => 9])->pluck('sku')->all());
        $this->get('/boutique/presentoirs/presentoir')->assertOk(); // la fiche reste joignable
        // Ancienne catégorie retirée : la redirection enregistrée est suivie.
        ProduitCategorie::create(['title' => 'Ancienne', 'slug' => 'ancienne', 'active' => false]);
        Redirect::create(['from_path' => '/boutique/ancienne', 'to_path' => '/boutique']);
        $this->get('/boutique/ancienne')->assertRedirect('/boutique');
        $this->get('/boutique/inconnue')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/boutique/presentoirs<', false);

        // Vitrine de la page de connexion : avantages et produits réservés aux pros.
        $this->get('/espace-pro/connexion')->assertOk()->assertSee('Prix négociés')->assertSee('vos prix HT dès la connexion')
            ->assertSee('Recommande en un clic')->assertSee('Réservé aux professionnels')->assertSee('Présentoir de comptoir');

        // Compte pro connecté : la catégorie revient dans la boutique, catalogue pro dans le compte.
        $client = $this->client(['cle' => 'cle-pro']);
        $this->actingAs($client, 'boutique')->get('/boutique')->assertSee('Présentoirs');
        $this->actingAs($client, 'boutique')->get('/espace-pro')->assertOk()->assertSee('Catalogue pro')->assertSee('Recommander ma dernière commande');
    }

    public function test_recommander_remet_la_commande_au_panier(): void
    {
        $this->catalogueRefonte();
        $client = $this->client(['cle' => 'cle-pro']);

        $this->post('/espace-pro/recommander/CMD-0007')->assertForbidden();
        $this->actingAs($client, 'boutique')->post('/espace-pro/recommander/CMD-0007')
            ->assertRedirect('/boutique/panier')->assertSessionHas('statut', fn ($s) => str_contains($s, '1 article plus en vente'));
        $this->assertSame(['PRES-30' => 3], Panier::lignes());
        $this->actingAs($client, 'boutique')->post('/espace-pro/recommander/AUTRE-1')->assertNotFound();
    }

    public function test_bloc_offre_d_un_produit(): void
    {
        $this->catalogueRefonte();
        $html = view('cms::blocks.offre-produit', ['data' => ['titre' => 'Commander', 'produit' => 'VERRE-1'], 'options' => []])->render();
        $this->assertStringContainsString("4,90\u{00A0}€", $html);
        $this->assertStringContainsString('Ajouter au panier', $html);
        $this->assertStringContainsString('/boutique/proteger-mon-verre/capot', $html);
        $this->assertSame('', trim(view('cms::blocks.offre-produit', ['data' => ['produit' => 'INCONNU'], 'options' => []])->render()));
    }

    public function test_demande_de_compte_avec_avantages_et_etapes(): void
    {
        Setting::put(['espace_pro_avantages' => 'Prix négociés : vos prix HT dès la connexion']);
        $this->get('/espace-pro/demande')->assertOk()
            ->assertSeeInOrder(['class="ep-demande"', 'Envoyer ma demande', 'Ce que vous obtenez', 'Prix négociés', 'Comment ça se passe', 'Nous validons votre compte'], false);
    }
}
