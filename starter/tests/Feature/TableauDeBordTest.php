<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Widgets\ATraiter;
use Appolo\Cms\Filament\Widgets\EtatDuSite;
use Appolo\Cms\Models\Commande;
use Appolo\Cms\Models\Demande;
use Appolo\Cms\Models\Diagnostic;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableauDeBordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_a_traiter_montre_les_nouvelles_demandes_et_celles_restees_hors_de_gestion(): void
    {
        $this->actingAs(User::factory()->create());
        $demande = Demande::create(['type' => 'devis', 'prenom' => 'Camille', 'nom' => 'Martin', 'societe' => 'Boulangerie Martin', 'email' => 'c@m.test']);
        $demande->forceFill(['statut' => 'nouvelle', 'gestion_status' => 'echec'])->save();
        Demande::create(['type' => 'contact', 'prenom' => 'A', 'nom' => 'B', 'societe' => 'Traitée SA', 'email' => 'a@b.test'])
            ->forceFill(['statut' => 'traitee', 'gestion_status' => 'envoyee'])->save();

        Livewire::test(ATraiter::class)
            ->assertSee('Boulangerie Martin')->assertDontSee('Traitée SA')
            ->assertSee('pas encore dans Gestion')
            ->assertSee('tableActionRecord='.$demande->id, false)
            ->assertDontSee('commandes payées')->assertDontSee('en 7 jours');
    }

    public function test_commandes_et_diagnostics_seulement_quand_le_module_est_actif(): void
    {
        $this->actingAs(User::factory()->create());
        Setting::put(['boutique_active' => true, 'diagnostic_actif' => true]);
        Commande::create(['email' => 'a@a.fr', 'nom' => 'Garage Dupont', 'lignes' => [], 'montant_ttc' => 120, 'statut' => Commande::PAYEE, 'payee_at' => now()]);
        $d = Diagnostic::create(['url' => 'https://www.exemple.fr/', 'prenom' => 'Camille', 'nom' => 'Martin', 'email' => 'c@m.test']);
        $d->forceFill(['statut' => 'termine', 'score' => 72])->save();

        Livewire::test(ATraiter::class)
            ->assertSee('Garage Dupont')->assertSee('120,00 €')
            ->assertSee('www.exemple.fr')->assertSee('score moyen');
    }

    public function test_le_redacteur_ne_voit_pas_les_demandes(): void
    {
        $this->actingAs(User::factory()->redacteur()->create());

        $this->assertFalse(ATraiter::canView());
        $this->assertTrue(EtatDuSite::canView());
    }

    public function test_etat_du_site_liste_les_modifications_et_les_points_a_corriger(): void
    {
        $this->actingAs(User::factory()->create());
        $sansDescription = Page::create(['title' => 'Tarifs sans description', 'slug' => 'tarifs', 'status' => 'publiee']);
        Page::create(['title' => 'Bien décrite', 'slug' => 'bien', 'status' => 'publiee', 'seo' => ['description' => 'Une description.']]);
        Page::create(['title' => 'Brouillon muet', 'slug' => 'brouillon', 'status' => 'brouillon']);
        Guide::create(['title' => 'Guide avec chapô', 'slug' => 'g1', 'categorie' => 'conseils', 'status' => 'publiee', 'chapo' => 'Deux phrases.']);
        Guide::create(['title' => 'Guide nu', 'slug' => 'g2', 'categorie' => 'conseils', 'status' => 'publiee']);
        $muette = Media::create(['uuid' => 'aaa', 'type' => 'image', 'name' => 'photo-muette', 'original_name' => 'a.jpg', 'mime' => 'image/webp', 'size' => 1, 'width' => 10, 'height' => 10]);
        Media::create(['uuid' => 'bbb', 'type' => 'image', 'name' => 'photo-inutilisee', 'original_name' => 'b.jpg', 'mime' => 'image/webp', 'size' => 1, 'width' => 10, 'height' => 10]);
        Page::create(['title' => 'Galerie', 'slug' => 'galerie', 'status' => 'publiee', 'seo' => ['description' => 'x'],
            'blocks' => [['type' => 'texte_visuel', 'data' => ['media' => $muette->id]]]]);

        Livewire::test(EtatDuSite::class)
            ->assertSee('Modifiés récemment')->assertSee('Galerie')
            ->assertSee('Tarifs sans description')->assertSee('/admin/pages/'.$sansDescription->id.'/edit', false)
            ->assertDontSee('Brouillon muet</span><span class="tdb-meta">Corriger', false)
            ->assertSee('Guide « Guide nu »')->assertDontSee('Guide « Guide avec chapô »')
            ->assertSee('photo-muette')->assertDontSee('photo-inutilisee')
            ->assertSee('1 brouillon');
    }
}
