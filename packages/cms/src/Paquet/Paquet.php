<?php

namespace Appolo\Cms\Paquet;

use RuntimeException;
use ZipArchive;

/**
 * Paquet de site ouvert en lecture : manifeste contrôlé (format, empreinte de chaque fichier), contenus décodés,
 * et accès aux fichiers des médias. Un paquet abîmé ou d'un autre format est refusé d'emblée.
 */
class Paquet
{
    public array $manifeste;

    /** @var array<string, array> pages par adresse */
    public array $pages = [];

    /** @var array<string, array> guides par slug */
    public array $guides = [];

    /** @var array<string, array> réalisations par slug */
    public array $realisations = [];

    /** @var array<string, array> menus par emplacement */
    public array $menus = [];

    /** @var array<string, array> redirections par adresse de départ */
    public array $redirections = [];

    /** @var array<string, array> catégories de la boutique par adresse (slug) */
    public array $categories = [];

    /** @var array<string, array> fiches produits par code (sku) */
    public array $produits = [];

    public array $reglages = [];

    public ?array $theme = null;

    /** @var array<string, array> médias par uuid */
    public array $medias = [];

    private ZipArchive $zip;

    public function __construct(public string $fichier)
    {
        $this->zip = new ZipArchive;
        if ($this->zip->open($fichier, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Ce fichier n\'est pas une archive zip lisible.');
        }
        $manifeste = json_decode((string) $this->zip->getFromName('manifest.json'), true);
        if (! is_array($manifeste) || ($manifeste['format'] ?? null) !== Exporteur::FORMAT) {
            throw new RuntimeException('Ce fichier n\'est pas un paquet de site '.Exporteur::FORMAT.'.');
        }
        $this->manifeste = $manifeste;

        // Chaque fichier doit être celui annoncé par le manifeste, et rien d'autre.
        $annonces = (array) ($manifeste['fichiers'] ?? []);
        for ($i = 0; $i < $this->zip->numFiles; $i++) {
            $nom = (string) $this->zip->getNameIndex($i);
            if ($nom === 'manifest.json' || str_ends_with($nom, '/')) {
                continue;
            }
            if (str_contains($nom, '..') || str_starts_with($nom, '/')) {
                throw new RuntimeException("Chemin refusé dans le paquet : $nom");
            }
            if (! isset($annonces[$nom]) || ! hash_equals((string) $annonces[$nom], hash('sha256', (string) $this->zip->getFromIndex($i)))) {
                throw new RuntimeException("Fichier abîmé ou inattendu dans le paquet : $nom");
            }
        }
        foreach (array_keys($annonces) as $nom) {
            if ($this->zip->locateName($nom) === false) {
                throw new RuntimeException("Fichier manquant dans le paquet : $nom");
            }
        }

        foreach ($annonces as $nom => $_) {
            if (preg_match('#^pages/[^/]+\.json$#', $nom)) {
                $page = $this->json($nom);
                $this->pages[$page['path']] = $page;
            } elseif (preg_match('#^guides/[^/]+\.json$#', $nom)) {
                $guide = $this->json($nom);
                $this->guides[$guide['slug']] = $guide;
            } elseif (preg_match('#^realisations/[^/]+\.json$#', $nom)) {
                $realisation = $this->json($nom);
                $this->realisations[$realisation['slug']] = $realisation;
            } elseif (preg_match('#^boutique/categories/[^/]+\.json$#', $nom)) {
                $categorie = $this->json($nom);
                $this->categories[$categorie['slug']] = $categorie;
            } elseif (preg_match('#^boutique/produits/[^/]+\.json$#', $nom)) {
                $produit = $this->json($nom);
                $this->produits[$produit['sku']] = $produit;
            }
        }
        ksort($this->pages);
        ksort($this->categories);
        ksort($this->produits);
        $this->menus = collect($this->json('menus.json', []))->keyBy('location')->all();
        $this->redirections = collect($this->json('redirections.json', []))->keyBy('from_path')->all();
        $this->reglages = (array) $this->json('reglages.json', []);
        $this->theme = $this->json('theme/jetons.json');
        $this->medias = collect($this->json('medias/medias.json', []))->keyBy('uuid')->all();
    }

    public function __destruct()
    {
        try {
            $this->zip->close();
        } catch (\Throwable) {
        }
    }

    /** Contenu d'un fichier du paquet (fichier d'un média, par exemple). */
    public function contenu(string $nom): string
    {
        $contenu = $this->zip->getFromName($nom);
        if ($contenu === false) {
            throw new RuntimeException("Fichier manquant dans le paquet : $nom");
        }

        return $contenu;
    }

    /** Empreinte d'un média du paquet : ses fichiers et leurs empreintes, dans l'ordre. */
    public function empreinteMedia(string $uuid): string
    {
        $fichiers = [];
        foreach ((array) ($this->medias[$uuid]['files'] ?? []) as $nom) {
            $fichiers[$nom] = (string) ($this->manifeste['fichiers']["medias/$uuid/$nom"] ?? '');
        }
        ksort($fichiers);

        return hash('sha256', json_encode($fichiers));
    }

    private function json(string $nom, mixed $defaut = null): mixed
    {
        $contenu = $this->zip->getFromName($nom);

        return $contenu === false ? $defaut : json_decode($contenu, true, flags: JSON_THROW_ON_ERROR);
    }
}
