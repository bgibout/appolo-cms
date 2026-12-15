<?php

namespace Appolo\Cms\Boutique\Reprise;

use Appolo\Cms\Boutique\ComptesGestion;
use Appolo\Cms\Boutique\GestionIndisponible;
use Appolo\Cms\Models\ClientBoutique;
use Appolo\Cms\Models\Produit;
use Appolo\Cms\Models\ProduitCategorie;
use Appolo\Cms\Support\MediaStore;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Reprise de l'ancienne boutique PrestaShop, relançable sans doublon (fiche retrouvée par son code, compte par son
 * e-mail). Fiches : en brouillon (ou publiées si demandé et actives là-bas), rangées dans leur catégorie, photos
 * téléchargées depuis l'ancien site, description en bloc de texte ; le code (référence) relie à l'article de la gestion.
 * Comptes : envoyés à la gestion comme des demandes (SIRET contrôlé dans SIRENE), que l'équipe valide ; le client
 * reçoit alors le lien de connexion, et celui pour choisir son mot de passe (Boutique\Invitation). Un mot de passe
 * PrestaShop 1.7 et plus (bcrypt) est gardé tel quel : la connexion ne change pas.
 */
class RepriseBoutique
{
    /** Balises gardées des descriptions (le rendu du bloc les nettoie encore). */
    private const BALISES = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><a><table><thead><tbody><tr><th><td>';

    /** @var list<array{quoi: string, etat: string, detail: string}> */
    public array $lignes = [];

    /** @param array<string, string> $codes code de la gestion par n° de produit PrestaShop, pour les fiches sans référence */
    public function __construct(private PrestaShop $source, private bool $essai = false, private ?string $images = null, private bool $publier = false, private array $codes = []) {}

    /**
     * Correspondance lue d'un fichier : une ligne « n° PrestaShop;code » par produit (séparateur ; , ou tabulation,
     * ligne d'en-tête et lignes sans code ignorées).
     *
     * @return array<string, string>
     */
    public static function lireCorrespondance(string $fichier): array
    {
        $codes = [];
        foreach (file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ligne) {
            $champs = array_map('trim', preg_split('/[;,\t]/', $ligne) ?: []);
            if (ctype_digit($champs[0] ?? '') && ($code = end($champs)) !== '' && $code !== $champs[0]) {
                $codes[$champs[0]] = $code;
            }
        }

        return $codes;
    }

    /** @return array<string, int> nombre de fiches par état */
    public function fiches(): array
    {
        $etats = [];
        foreach ($this->source->produits() as $p) {
            $p['sku'] = ($this->codes[$p['id']] ?? '') ?: $p['sku'];
            $quoi = 'n° '.$p['id'].' · '.($p['sku'] ?: 'sans code').' · '.$p['titre'];
            [$etat, $detail] = match (true) {
                $p['sku'] === '' => ['ignoree', 'pas de référence : donner son code de la gestion dans la correspondance (--correspondance)'],
                mb_strlen($p['sku']) > 60 => ['ignoree', 'référence de plus de 60 caractères'],
                Produit::query()->where('sku', $p['sku'])->exists() => ['deja', 'fiche déjà présente (reprise ou rédigée), gardée telle quelle'],
                $this->essai => ['a_reprendre', $this->resumeFiche($p)],
                default => $this->creerFiche($p),
            };
            $this->lignes[] = ['quoi' => 'Fiche '.$quoi, 'etat' => $etat, 'detail' => $detail];
            $etats[$etat] = ($etats[$etat] ?? 0) + 1;
        }

        return $etats;
    }

    /**
     * @return array<string, int> nombre de comptes par état
     *
     * @throws GestionIndisponible la reprise s'arrête ; relancée, elle reprend où elle en était
     */
    public function comptes(): array
    {
        $etats = [];
        foreach ($this->source->clients() as $c) {
            $quoi = 'Compte '.$c['email'].($c['societe'] ? ' · '.$c['societe'] : '');
            [$etat, $detail] = match (true) {
                ! filter_var($c['email'], FILTER_VALIDATE_EMAIL) => ['ignore', 'adresse e-mail invalide'],
                ClientBoutique::query()->where('email', $c['email'])->exists() => ['deja', 'compte déjà présent, gardé tel quel'],
                strlen($c['siret']) !== 14 => ['ignore', ($c['siret'] === '' ? 'pas de SIRET' : 'SIRET illisible ('.$c['siret'].')').' : à inviter à faire une demande de compte'],
                $this->essai => ['a_reprendre', self::bcrypt($c['mot_de_passe']) ? 'mot de passe gardé' : 'mot de passe à choisir par le client'],
                default => $this->creerCompte($c),
            };
            $this->lignes[] = ['quoi' => $quoi, 'etat' => $etat, 'detail' => $detail];
            $etats[$etat] = ($etats[$etat] ?? 0) + 1;
        }

        return $etats;
    }

    /** @return array{0: string, 1: string} */
    private function creerCompte(array $c): array
    {
        $client = new ClientBoutique([
            'email' => $c['email'], 'societe' => Str::limit($c['societe'] ?: trim($c['prenom'].' '.$c['nom']), 190, ''), 'siret' => $c['siret'],
            'prenom' => Str::limit($c['prenom'], 100, '') ?: null, 'nom' => Str::limit($c['nom'], 100, '') ?: null, 'telephone' => Str::limit($c['telephone'], 40, '') ?: null,
            'message' => 'Compte repris de l\'ancienne boutique (client n° '.$c['id'].(filled($c['depuis']) ? ' depuis le '.date('d/m/Y', strtotime((string) $c['depuis'])) : '').').',
            'statut' => ClientBoutique::PENDING,
        ]);
        $client->cle = (string) Str::uuid();
        try {
            ComptesGestion::demander($client);
        } catch (ValidationException $e) {
            return ['refuse', 'refusé par la gestion : '.implode(' ', $e->validator->errors()->all())];
        }
        $client->forceFill(['repris_at' => now(), 'reprise_id' => $c['id']])->save();
        $garde = self::bcrypt($c['mot_de_passe']);
        if ($garde) {
            // Empreinte écrite telle quelle (le cast « hashed » refuserait un coût différent de celui du site).
            DB::table($client->getTable())->where('id', $client->id)->update(['password' => $c['mot_de_passe']]);
        }

        return ['repris', 'demande envoyée à la gestion, à valider ; '.($garde ? 'mot de passe gardé' : 'mot de passe à choisir par le client')];
    }

    /** @return array{0: string, 1: string} */
    private function creerFiche(array $p): array
    {
        $notes = [];
        $photos = [];
        foreach ($this->images ? $p['images'] : [] as $rang => $id) {
            $media = $this->telecharger($id, ($p['slug'] ?: Str::slug($p['sku'])).'-'.($rang + 1).'.jpg', $p['titre']);
            $media ? $photos[] = $media : $notes[] = "image $id introuvable";
        }
        $produit = Produit::create([
            'sku' => $p['sku'],
            'title' => Str::limit($p['titre'] ?: $p['sku'], 160, ''),
            'slug' => $this->adresse($p['slug'] ?: Str::slug($p['titre']) ?: Str::slug($p['sku'])),
            'categorie_id' => $this->categorie($p['categorie'])->id,
            'chapo' => $p['chapo'] ?: null,
            'photos' => $photos,
            'caracteristiques' => array_values(array_filter($p['caracteristiques'], fn ($c) => $c['libelle'] !== '' && $c['valeur'] !== '')),
            'blocks' => filled($description = self::description($p['description'])) ? [['type' => 'texte', 'data' => ['titre' => null, 'contenu' => $description]]] : [],
            'status' => $this->publier && $p['actif'] ? 'publiee' : 'brouillon',
            'seo' => $p['seo'],
        ]);
        if (! $this->images && $p['images']) {
            $notes[] = count($p['images']).' image(s) non reprise(s) (adresse de l\'ancien site non donnée)';
        }

        return ['reprise', trim(($produit->status === 'publiee' ? 'publiée' : 'en brouillon').', '.count($photos).' photo(s)'.($notes ? ' ; '.implode(', ', $notes) : ''))];
    }

    private function resumeFiche(array $p): string
    {
        return ($p['categorie']['titre'] ?? 'catégorie « Produits »').', '.count($p['images']).' image(s), '.count($p['caracteristiques']).' caractéristique(s)'.($p['actif'] ? '' : ', inactive là-bas');
    }

    private function categorie(?array $c): ProduitCategorie
    {
        $c ??= ['titre' => 'Produits', 'slug' => 'produits', 'chapo' => '', 'ordre' => 0];
        $slug = Str::slug($c['slug'] ?: $c['titre']) ?: 'produits';
        if (in_array($slug, ['panier', 'commande', 'abonnement'], true)) {
            $slug .= '-boutique';
        }

        return ProduitCategorie::query()->firstOrCreate(['slug' => $slug], ['title' => Str::limit($c['titre'], 120, ''), 'chapo' => $c['chapo'] ?: null, 'ordre' => $c['ordre']]);
    }

    /** Adresse libre : celle d'origine, suivie de -2, -3… si une autre fiche l'a déjà. */
    private function adresse(string $base): string
    {
        $base = Str::limit(Str::slug($base), 110, '') ?: 'produit';
        $slug = $base;
        for ($n = 2; Produit::query()->where('slug', $slug)->exists(); $n++) {
            $slug = "$base-$n";
        }

        return $slug;
    }

    private function telecharger(int $id, string $nom, string $alt): ?int
    {
        try {
            $reponse = Http::timeout(30)->get(rtrim((string) $this->images, '/').'/'.PrestaShop::cheminImage($id));
        } catch (ConnectionException) {
            return null;
        }
        if (! $reponse->successful() || ! str_starts_with((string) $reponse->header('Content-Type'), 'image/')) {
            return null;
        }
        $fichier = tempnam(sys_get_temp_dir(), 'ps');
        file_put_contents($fichier, $reponse->body());
        try {
            return MediaStore::create($fichier, $nom, ['alt' => Str::limit($alt, 250, '')])->id;
        } catch (\Throwable $e) {
            report($e);

            return null;
        } finally {
            @unlink($fichier);
        }
    }

    /** Description PrestaShop en HTML simple : balises de mise en forme seulement, sans styles ni classes. */
    private static function description(string $html): string
    {
        $html = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#is', '', $html), self::BALISES);
        $html = preg_replace('/\s(style|class|id|align|width|height|data-[\w-]+)\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html);
        $html = preg_replace('#<(p|li|h2|h3|h4)>\s*(&nbsp;|\s)*</\1>#i', '', (string) $html);

        return trim((string) $html);
    }

    private static function bcrypt(string $empreinte): bool
    {
        return (password_get_info($empreinte)['algo'] ?? null) === PASSWORD_BCRYPT;
    }
}
