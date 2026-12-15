<?php

namespace Appolo\Cms\Paquet;

use Appolo\Cms\Blocks\Schema as BlockSchema;
use Appolo\Cms\Models\Guide;
use Appolo\Cms\Models\Media;
use Appolo\Cms\Models\MediaFolder;
use Appolo\Cms\Models\Menu;
use Appolo\Cms\Models\Page;
use Appolo\Cms\Models\PaquetImport;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Models\Realisation;
use Appolo\Cms\Models\Redirect;
use Appolo\Cms\Models\Setting;
use Appolo\Cms\Support\Theme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Applique un paquet au site, d'après une simulation recalculée au moment de l'import et les choix faits.
 * Chaque opération est notée avec l'état d'avant, pour l'annulation (Annulation). Tout se fait dans une transaction ;
 * en cas d'échec, les fichiers de médias écrits sont retirés et ceux remplacés remis en place.
 */
class Importeur
{
    /** @var list<array> opérations faites, dans l'ordre */
    private array $operations = [];

    /** @var array<string, int> compte des opérations par type et action */
    private array $compte = [];

    private References $refs;

    /** Dossiers de médias écrits (à retirer si l'import échoue) et sauvegardés (à remettre). */
    private array $ecrits = [];

    private array $sauves = [];

    public function __construct(private Paquet $paquet, private PaquetImport $journal) {}

    public function appliquer(): array
    {
        $mode = $this->journal->mode;
        $sim = Simulation::calculer($this->paquet, $mode);
        if ($sim['bloquants']) {
            throw new RuntimeException(implode("\n", $sim['bloquants']));
        }
        $choix = array_merge(Simulation::choixParDefaut($sim), (array) $this->journal->choix);

        try {
            DB::transaction(function () use ($sim, $choix, $mode) {
                $this->medias($sim, $choix['medias']);
                $this->refs = References::pourImport();
                $this->contenus($sim, $choix, $mode);
                $this->menus($sim, $choix['menus']);
                $this->redirections($sim, $choix['redirections']);
                $this->reglages($choix['reglages']);
                $this->theme($choix['theme']);
                // Modules dont le paquet a besoin (réalisations…) : activés, et rétablis si l'import est annulé.
                foreach (Prerequis::activerModules($this->paquet->manifeste) as $cle => $etat) {
                    $this->noter('reglage', 'modifie', ['cle' => $cle] + $etat);
                }
            });
        } catch (\Throwable $e) {
            $disque = Storage::disk('public');
            foreach ($this->ecrits as $dossier) {
                $disque->deleteDirectory($dossier);
            }
            foreach ($this->sauves as $uuid => $sauvegarde) {
                $this->remettreFichiers($uuid, $sauvegarde);
            }
            throw $e;
        }
        Cache::forget('settings');
        Cache::forget('menus');
        Media::flushCache();

        return ['operations' => $this->operations, 'compte' => $this->compte,
            'avertissements' => array_values(array_unique(array_merge($sim['avertissements'], array_map(fn ($m) => "Référence introuvable, retirée : $m", $this->refs->manquantes))))];
    }

    private function noter(string $type, string $action, array $operation = []): void
    {
        $this->operations[] = ['type' => $type, 'action' => $action] + $operation;
        $this->compte["$type.$action"] = ($this->compte["$type.$action"] ?? 0) + 1;
    }

    private function medias(array $sim, string $choix): void
    {
        $disque = Storage::disk('public');
        foreach ($sim['medias'] as $ligne) {
            $action = Simulation::action($ligne['etat'], $choix === 'ignorer' ? 'ajouter' : $choix, 'mise-a-jour'); // un média nouveau est toujours ajouté : des contenus en dépendent
            if (! $action) {
                continue;
            }
            $uuid = $ligne['cle'];
            $fiche = $this->paquet->medias[$uuid];
            $attributs = array_diff_key($fiche, ['files' => 1, 'folder' => 1, 'uuid' => 1]);
            $attributs['folder_id'] = filled($fiche['folder'] ?? null) ? MediaFolder::firstOrCreate(['name' => $fiche['folder']])->id : null;

            if ($action === 'creer') {
                $this->ecrits[] = "media/$uuid";
                $this->ecrireFichiers($uuid, $fiche);
                $media = new Media(['uuid' => $uuid]);
                $media->forceFill($attributs)->save();
                $this->noter('media', 'cree', ['id' => $media->id]);
            } else {
                $media = Media::where('uuid', $uuid)->firstOrFail();
                // Les fichiers d'avant sont gardés dans le dossier de l'import, pour l'annulation.
                $sauvegarde = $this->journal->dossier()."/medias/$uuid";
                foreach ($disque->files("media/$uuid") as $chemin) {
                    Storage::disk('local')->put($sauvegarde.'/'.basename($chemin), (string) $disque->get($chemin));
                }
                $this->sauves[$uuid] = $sauvegarde;
                $avant = $this->etat($media);
                $disque->deleteDirectory("media/$uuid");
                $this->ecrireFichiers($uuid, $fiche);
                $media->forceFill($attributs)->save();
                $this->noter('media', 'modifie', ['id' => $media->id, 'avant' => $avant, 'fichiers' => $sauvegarde]);
            }
        }
    }

    private function ecrireFichiers(string $uuid, array $fiche): void
    {
        foreach ((array) ($fiche['files'] ?? []) as $nom) {
            Storage::disk('public')->put("media/$uuid/".basename((string) $nom), $this->paquet->contenu("medias/$uuid/$nom"));
        }
    }

    private function remettreFichiers(string $uuid, string $sauvegarde): void
    {
        $disque = Storage::disk('public');
        $disque->deleteDirectory("media/$uuid");
        foreach (Storage::disk('local')->files($sauvegarde) as $chemin) {
            $disque->put("media/$uuid/".basename($chemin), (string) Storage::disk('local')->get($chemin));
        }
    }

    /** Pages, guides et réalisations : squelettes des nouveaux d'abord (pour que les références se résolvent), puis contenus. */
    private function contenus(array $sim, array $choix, string $mode): void
    {
        $types = [
            'pages' => [Page::class, 'path', 'page'],
            'guides' => [Guide::class, 'slug', 'guide'],
            'realisations' => [Realisation::class, 'slug', 'realisation'],
            'categories' => [ProduitCategorie::class, 'slug', 'categorie'],
            'produits' => [Produit::class, 'sku', 'produit'],
        ];
        $plan = [];
        foreach ($types as $groupe => [$classe, $cle, $type]) {
            foreach ($sim[$groupe] ?? [] as $ligne) {
                $action = Simulation::action($ligne['etat'], $choix["$groupe:{$ligne['cle']}"] ?? 'ignorer', $mode, (bool) ($ligne['demo'] ?? false));
                if ($action) {
                    $plan[$groupe][$ligne['cle']] = $action;
                }
            }
        }

        // Pages nouvelles : du haut vers le bas de l'arborescence, pour que la page parente existe déjà.
        $nouvelles = array_keys(array_filter($plan['pages'] ?? [], fn ($a) => $a === 'creer'));
        usort($nouvelles, fn ($a, $b) => [substr_count($a, '/') - ($a === '/'), $a] <=> [substr_count($b, '/') - ($b === '/'), $b]);
        foreach ($nouvelles as $path) {
            $data = $this->paquet->pages[$path];
            $page = new Page;
            $page->forceFill(['title' => $data['title'], 'slug' => $data['slug'], 'is_home' => (bool) $data['is_home'], 'status' => 'brouillon',
                'parent_id' => $this->parent($data), 'blocks' => [], 'seo' => []]);
            $page->path = $page->computePath();
            $page->saveQuietly();
            $this->refs->noter('page', $page->path, $page->id);
            $this->noter('page', 'cree', ['id' => $page->id]);
        }
        foreach (['guides' => Guide::class, 'realisations' => Realisation::class] as $groupe => $classe) {
            foreach (array_keys(array_filter($plan[$groupe] ?? [], fn ($a) => $a === 'creer')) as $slug) {
                $data = $this->paquet->{$groupe}[$slug];
                $modele = new $classe;
                $modele->forceFill(array_merge(['title' => $data['title'], 'slug' => $slug, 'status' => 'brouillon'], $groupe === 'guides' ? ['categorie' => $data['categorie']] : []));
                $modele->saveQuietly();
                if ($groupe === 'realisations') {
                    $this->refs->noter('realisation', $slug, $modele->id);
                }
                $this->noter($types[$groupe][2], 'cree', ['id' => $modele->id]);
            }
        }
        // Boutique : catégories d'abord, les fiches s'y rangent par leur adresse.
        foreach (array_keys(array_filter($plan['categories'] ?? [], fn ($a) => $a === 'creer')) as $slug) {
            $categorie = new ProduitCategorie;
            $categorie->forceFill(['title' => $this->paquet->categories[$slug]['title'], 'slug' => $slug])->saveQuietly();
            $this->noter('categorie', 'cree', ['id' => $categorie->id]);
        }
        foreach (array_keys(array_filter($plan['produits'] ?? [], fn ($a) => $a === 'creer')) as $sku) {
            $data = $this->paquet->produits[$sku];
            $produit = new Produit;
            $produit->forceFill(['sku' => $sku, 'title' => $data['title'], 'slug' => $data['slug'], 'status' => 'brouillon'])->saveQuietly();
            $this->noter('produit', 'cree', ['id' => $produit->id]);
        }

        // Contenus : remplis depuis le paquet (création et remplacement), passés en brouillon ou supprimés (démo).
        foreach ($types as $groupe => [$classe, $cle, $type]) {
            $ordre = $plan[$groupe] ?? [];
            if ($groupe === 'pages') {
                uksort($ordre, fn ($a, $b) => substr_count($a, '/') <=> substr_count($b, '/'));
            }
            foreach ($ordre as $valeurCle => $action) {
                $modele = $classe::query()->where($cle, $valeurCle)->firstOrFail();
                if ($action === 'brouillon') {
                    if ($modele->status !== 'brouillon') {
                        $this->noter($type, 'modifie', ['id' => $modele->id, 'avant' => ['status' => $modele->status]]);
                        $modele->forceFill(['status' => 'brouillon'])->save();
                    }

                    continue;
                }
                if ($action === 'supprimer') {
                    $this->noter($type, 'supprime', ['avant' => $modele->getAttributes()]);
                    $modele->delete();

                    continue;
                }
                $data = $this->paquet->{$groupe}[$valeurCle];
                if ($action === 'remplacer') {
                    $this->noter($type, 'modifie', ['id' => $modele->id, 'avant' => $this->etat($modele)]);
                }
                $modele->forceFill($this->attributs($groupe, $data))->save();
            }
        }
    }

    /** Attributs d'un contenu du paquet, références traduites en identifiants locaux. */
    private function attributs(string $groupe, array $data): array
    {
        $attributs = array_diff_key($data, ['path' => 1, 'parent' => 1, 'modifie_le' => 1]);
        // Date de modification d'origine gardée (plan du site, données structurées) : Eloquent ne l'écrase pas si elle est fournie.
        if (filled($data['modifie_le'] ?? null)) {
            $attributs['updated_at'] = Carbon::parse($data['modifie_le']);
        }
        $attributs['published_at'] = filled($data['published_at'] ?? null) ? Carbon::parse($data['published_at']) : null;
        $attributs['seo'] = $this->refs->structure($data['seo'] ?? []);
        $attributs['blocks'] = BlockSchema::upgrade($this->refs->blocs($data['blocks'] ?? []));
        if (array_key_exists('cover_media', $data)) {
            $attributs['cover_media'] = $this->refs->valeur('media', $data['cover_media']);
        }
        if ($groupe === 'pages') {
            $attributs['parent_id'] = $this->parent($data);
        }
        if ($groupe === 'categories') {
            unset($attributs['published_at'], $attributs['blocks']);
        }
        if ($groupe === 'produits') {
            unset($attributs['categorie']);
            $attributs['categorie_id'] = filled($data['categorie'] ?? null) ? ProduitCategorie::query()->where('slug', $data['categorie'])->value('id') : null;
            $attributs['photos'] = array_values(array_filter(array_map(fn ($ref) => $this->refs->valeur('media', $ref), (array) ($data['photos'] ?? []))));
        }

        return $attributs;
    }

    private function parent(array $data): ?int
    {
        if (blank($data['parent'] ?? null) || ! empty($data['is_home'])) {
            return null;
        }
        $id = $this->refs->valeur('page', 'page:'.$data['parent']);

        return $id ? (int) $id : null;
    }

    /** État d'un contenu avant remplacement : ses attributs bruts, tels qu'en base (remis tels quels à l'annulation). */
    private function etat(Model $modele): array
    {
        return array_diff_key($modele->getAttributes(), ['id' => 1]);
    }

    private function menus(array $sim, string $choix): void
    {
        foreach ($sim['menus'] as $ligne) {
            if (! ($action = Simulation::action($ligne['etat'], $choix, 'mise-a-jour'))) {
                continue;
            }
            $data = $this->paquet->menus[$ligne['cle']];
            $menu = Menu::firstOrNew(['location' => $ligne['cle']]);
            $avant = $menu->exists ? $this->etat($menu) : null;
            $menu->forceFill(['name' => $data['name'], 'items' => $this->refs->menu($data['items'] ?? [])])->save();
            $this->noter('menu', $avant ? 'modifie' : 'cree', ['id' => $menu->id] + ($avant ? ['avant' => $avant] : []));
        }
    }

    private function redirections(array $sim, string $choix): void
    {
        foreach ($sim['redirections'] as $ligne) {
            if (! ($action = Simulation::action($ligne['etat'], $choix, 'mise-a-jour'))) {
                continue;
            }
            $data = $this->paquet->redirections[$ligne['cle']];
            $redirection = Redirect::firstOrNew(['from_path' => $ligne['cle']]);
            $avant = $redirection->exists ? $this->etat($redirection) : null;
            $redirection->forceFill(array_intersect_key($data, array_flip(['to_path', 'status_code', 'note'])))->save();
            $this->noter('redirection', $avant ? 'modifie' : 'cree', ['id' => $redirection->id] + ($avant ? ['avant' => $avant] : []));
        }
    }

    private function reglages(string $choix): void
    {
        if ($choix === 'ignorer') {
            return;
        }
        $enregistres = Setting::query()->pluck('value', 'key')->all();
        foreach ($this->paquet->reglages as $cle => $valeur) {
            if (in_array($cle, Portable::REGLAGES_EXCLUS, true) || ($choix === 'ajouter' && array_key_exists($cle, $enregistres))) {
                continue;
            }
            $valeur = $this->refs->structure([$cle => $valeur])[$cle];
            if (array_key_exists($cle, $enregistres) && Portable::egal($enregistres[$cle], $valeur)) {
                continue;
            }
            $this->noter('reglage', 'modifie', ['cle' => $cle, 'existait' => array_key_exists($cle, $enregistres), 'avant' => $enregistres[$cle] ?? null]);
            Setting::put([$cle => $valeur]);
        }
    }

    private function theme(string $choix): void
    {
        $local = Portable::theme();
        if ($this->paquet->theme === null || $choix === 'ignorer' || ($choix === 'ajouter' && $local !== null) || Portable::egal($local, $this->paquet->theme)) {
            return;
        }
        $this->noter('reglage', 'modifie', ['cle' => 'theme', 'existait' => Setting::query()->where('key', 'theme')->exists(), 'avant' => $local]);
        Setting::put(['theme' => $this->paquet->theme]);
        // Polices déposées : fichier repris du paquet, s'il y est.
        foreach ((array) ($this->paquet->theme['polices'] ?? []) as $police) {
            $chemin = Theme::fichierPolice($police['fichier'] ?? null);
            if ($chemin !== null && isset($this->paquet->manifeste['fichiers'][$chemin])) {
                Storage::disk('public')->put($chemin, $this->paquet->contenu($chemin));
            }
        }
    }
}
