<?php

namespace Appolo\Cms\Distribution;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Source des versions publiées. Chaque version est une archive appolo-cms-x.y.z.tar.gz accompagnée de sa fiche
 * appolo-cms-x.y.z.json (version, empreinte, signature, PHP demandé, date, notes). La source est l'API des GitHub
 * Releases du dépôt, ou un dossier local de fiches et d'archives (essais) ; le module Sites de backup.appolo.fr
 * prendra le relais (lot L7) avec le même format de fiche.
 */
class Depot
{
    public function __construct(private ?string $source = null)
    {
        $this->source ??= (string) config('cms.distribution.source');
    }

    /**
     * Versions publiées, de la plus récente à la plus ancienne. Les brouillons et préversions sont écartés.
     *
     * @return list<array{version: string, sha256: string, signature: string, archive: string, php?: string, cree_le?: string, notes?: string}>
     */
    public function versions(): array
    {
        $fiches = $this->estDossier() ? $this->fichesDuDossier() : $this->fichesGitHub();
        $fiches = array_values(array_filter($fiches, fn (array $f) => Version::normaliser((string) ($f['version'] ?? '')) !== null));
        usort($fiches, fn ($a, $b) => version_compare(Version::normaliser($b['version']), Version::normaliser($a['version'])));

        return $fiches;
    }

    public function fiche(?string $version = null): array
    {
        $versions = $this->versions();
        if ($version === null) {
            return $versions[0] ?? throw new RuntimeException('Aucune version publiée.');
        }
        foreach ($versions as $fiche) {
            if (Version::normaliser($fiche['version']) === Version::normaliser($version)) {
                return $fiche;
            }
        }
        throw new RuntimeException("Version $version introuvable.");
    }

    /** Télécharge l'archive d'une fiche dans $fichier, puis contrôle sa signature et son empreinte. */
    public function telecharger(array $fiche, string $fichier): void
    {
        if ($this->estDossier()) {
            copy($fiche['archive'], $fichier) || throw new RuntimeException('Copie de l\'archive impossible.');
        } else {
            Http::timeout(600)->withHeaders(['User-Agent' => 'appolo-cms'])->sink($fichier)->get($fiche['archive'])->throw();
        }
        Signature::verifierArchive($fiche, $fichier);
    }

    private function estDossier(): bool
    {
        return ! preg_match('#^https?://#', (string) $this->source);
    }

    private function fichesDuDossier(): array
    {
        $fiches = [];
        foreach (glob(rtrim((string) $this->source, '/').'/appolo-cms-*.json') ?: [] as $json) {
            $fiche = json_decode((string) file_get_contents($json), true);
            if (is_array($fiche)) {
                $fiche['archive'] = dirname($json).'/'.basename($json, '.json').'.tar.gz';
                $fiches[] = $fiche;
            }
        }

        return $fiches;
    }

    private function fichesGitHub(): array
    {
        $fiches = [];
        $reponse = Http::timeout(30)->withHeaders(['Accept' => 'application/vnd.github+json', 'User-Agent' => 'appolo-cms'])->get((string) $this->source)->throw();
        foreach ((array) $reponse->json() as $release) {
            if (! empty($release['draft']) || ! empty($release['prerelease'])) {
                continue;
            }
            $assets = collect($release['assets'] ?? [])->keyBy('name');
            $nom = 'appolo-cms-'.ltrim((string) ($release['tag_name'] ?? ''), 'v');
            if (! $assets->has("$nom.json") || ! $assets->has("$nom.tar.gz")) {
                continue;
            }
            $fiche = Http::timeout(30)->withHeaders(['User-Agent' => 'appolo-cms'])->get($assets["$nom.json"]['browser_download_url'])->throw()->json();
            if (is_array($fiche)) {
                $fiche['archive'] = $assets["$nom.tar.gz"]['browser_download_url'];
                $fiche['notes'] ??= (string) ($release['body'] ?? '');
                $fiches[] = $fiche;
            }
        }

        return $fiches;
    }
}
