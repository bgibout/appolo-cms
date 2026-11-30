<?php

namespace Tests\Feature;

use Appolo\Cms\Filament\Resources\Media\MediaResource;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Models\User;
use Appolo\Cms\Support\MediaStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function png(int $w, int $h): string
    {
        $file = tempnam(sys_get_temp_dir(), 'img');
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 7, 67, 247));
        imagepng($img, $file);

        return $file;
    }

    public function test_une_image_est_convertie_en_webp_avec_ses_variantes(): void
    {
        $media = MediaStore::create($this->png(3000, 1500), 'capture-appli.png', ['alt' => 'Capture']);

        $this->assertSame('image', $media->type);
        $this->assertSame([2400, 1200], [$media->width, $media->height]);
        $this->assertSame([480, 960, 1600], $media->variants);
        $this->assertSame('Capture appli', $media->name);
        Storage::disk('public')->assertExists(['media/'.$media->uuid.'/image.webp', 'media/'.$media->uuid.'/image-480.webp']);
        $this->assertStringContainsString('960w', $media->srcset());

        // Une image de 1280 px n'a pas de variante 1600 : l'adresse demandée retombe sur l'original.
        $petite = MediaStore::create($this->png(1280, 720), 'vitrine.png');
        $this->assertSame([480, 960], $petite->variants);
        $this->assertStringContainsString('/image.webp?', $petite->url(1600));
    }

    public function test_remplacer_garde_l_adresse_et_refuse_un_autre_type(): void
    {
        $media = MediaStore::create($this->png(800, 600), 'a.png');
        $path = $media->path();

        MediaStore::replace($media, $this->png(400, 300), 'b.png');
        $this->assertSame($path, $media->fresh()->path());
        $this->assertSame(400, $media->fresh()->width);

        $mp4 = tempnam(sys_get_temp_dir(), 'v');
        file_put_contents($mp4, base64_decode('AAAAIGZ0eXBpc29tAAACAGlzb21pc28yYXZjMW1wNDEAAAAIZnJlZQ=='));
        $this->expectException(InvalidArgumentException::class);
        MediaStore::replace($media, $mp4, 'c.mp4');
    }

    public function test_un_svg_est_nettoye(): void
    {
        $svg = tempnam(sys_get_temp_dir(), 's');
        file_put_contents($svg, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 40" onload="alert(1)"><script>alert(2)</script><a href="javascript:alert(3)"><rect width="10" height="10"/></a></svg>');

        $media = MediaStore::create($svg, 'logo.svg');
        $content = Storage::disk('public')->get($media->path());

        $this->assertSame([120, 40], [$media->width, $media->height]);
        $this->assertStringNotContainsString('script', $content);
        $this->assertStringNotContainsString('onload', $content);
        $this->assertStringNotContainsString('javascript', $content);
        $this->assertStringContainsString('<rect', $content);
    }

    public function test_formats_et_poids_refuses(): void
    {
        $txt = tempnam(sys_get_temp_dir(), 't');
        file_put_contents($txt, 'bonjour');
        try {
            MediaStore::create($txt, 'note.txt');
            $this->fail('Format accepté à tort');
        } catch (InvalidArgumentException) {
        }

        Setting::put(['media_max_mo' => 1]);
        $big = tempnam(sys_get_temp_dir(), 'b');
        file_put_contents($big, str_repeat('a', 2 * 1024 * 1024));
        $this->expectExceptionMessage('trop lourd');
        MediaStore::create($this->pad($big), 'gros.png');
    }

    private function pad(string $file): string
    {
        // PNG valide suivi de données : passe le contrôle de format, pas celui du poids.
        $png = file_get_contents($this->png(10, 10));
        file_put_contents($file, $png.str_repeat("\0", 2 * 1024 * 1024));

        return $file;
    }

    public function test_usages_et_suppression_bloquee(): void
    {
        $used = MediaStore::create($this->png(100, 100), 'used.png');
        $logo = MediaStore::create($this->png(100, 100), 'logo.png');
        $free = MediaStore::create($this->png(100, 100), 'free.png');
        Page::create(['title' => 'Accueil', 'slug' => 'accueil', 'blocks' => [
            ['type' => 'logos', 'data' => ['clients' => [['nom' => 'X', 'logo_media' => $logo->id]]]],
            ['type' => 'hero', 'data' => ['media' => (string) $used->id]],
        ]]);
        Setting::put(['image_partage_media' => $free->id]);

        $this->assertSame(['Page « Accueil »'], $used->usages());
        $this->assertSame(['Page « Accueil »'], $logo->usages());
        $this->assertSame(['Réglages du site'], $free->usages());

        Setting::put(['image_partage_media' => null]);
        $this->actingAs(User::factory()->create());
        MediaResource::deleteUnused(Media::all());

        $this->assertEqualsCanonicalizing([$used->id, $logo->id], Media::pluck('id')->all());
        Storage::disk('public')->assertMissing('media/'.$free->uuid.'/image.webp');
    }

    public function test_le_gabarit_affiche_l_image_avec_srcset_et_texte_alternatif(): void
    {
        $media = MediaStore::create($this->png(2000, 1000), 'hero.png', ['alt' => 'Écran de vitrine', 'focal_x' => 30]);
        Menu::create(['location' => 'principal', 'name' => 'Menu', 'items' => []]);
        Page::create(['title' => 'Test', 'slug' => 'test', 'status' => 'publiee', 'blocks' => [['type' => 'hero', 'data' => ['titre' => 'T', 'visuel' => 'image', 'media' => $media->id]]]]);

        $this->get('/test')->assertSee('alt="Écran de vitrine"', false)->assertSee('srcset=', false)->assertSee('object-position: 30% 50%', false);
    }

    public function test_visuels_fournis_remplaces_a_adresse_constante(): void
    {
        Storage::fake('local');
        $media = MediaStore::create($this->png(800, 600), 'accueil.png', ['alt' => 'Ancien']);
        $adresse = $media->path();
        $taille = $media->size;

        $dossier = sys_get_temp_dir().'/visuels-'.uniqid();
        mkdir($dossier);
        copy($this->png(1200, 900), "$dossier/accueil.png");
        copy($this->png(400, 300), "$dossier/orphelin.png");
        file_put_contents("$dossier/textes.json", json_encode(['accueil.png' => 'Écran d\'accueil refait']));

        $this->artisan('cms:visuels', ['dossier' => $dossier, '--simulation' => true])->expectsOutputToContain('À mettre à jour : accueil.png')->assertSuccessful();
        $this->assertSame($taille, $media->fresh()->size, 'la simulation ne change rien');

        $this->artisan('cms:visuels', ['dossier' => $dossier])
            ->expectsOutputToContain('Mis à jour : accueil.png')->expectsOutputToContain('Sans média : orphelin.png')->assertSuccessful();
        $media->refresh();
        $this->assertSame($adresse, $media->path(), 'même adresse ; seul le paramètre ?v= change, pour les caches');
        $this->assertSame([1200, 'Écran d\'accueil refait'], [$media->width, $media->alt]);
        $this->assertSame(1, Media::count(), 'un fichier sans média n\'est pas créé');

        $this->artisan('cms:visuels', ['dossier' => $dossier])->expectsOutputToContain('Visuels déjà à jour')->assertSuccessful();
    }

    public function test_favicon_renvoie_vers_l_icone_du_site(): void
    {
        $this->get('/favicon.ico')->assertNotFound();

        $svg = tempnam(sys_get_temp_dir(), 'ico').'.svg';
        file_put_contents($svg, '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"><rect width="64" height="64"/></svg>');
        $icone = MediaStore::create($svg, 'favicon.svg');
        Setting::put(['icone_media' => $icone->id]);

        $this->get('/favicon.ico')->assertStatus(301)->assertRedirect($icone->url());
    }
}
