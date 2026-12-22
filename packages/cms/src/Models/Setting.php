<?php

namespace Appolo\Cms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Réglages du site (coordonnées, réseaux, mesure d'audience, liens vers l'appli), en clé/valeur. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    /** Valeurs par défaut, reprises tant qu'un réglage n'a pas été enregistré. */
    public const DEFAULTS = [
        // Identité du site : nom affiché (onglet, partage, données structurées), logos et icône (médiathèque).
        'nom_site' => 'Mon site',
        'accroche' => null,
        // Ligne de l'éditeur dans le pied de page ; vide : « Édité par {raison sociale}. »
        'mention_editeur' => null,
        'logo_media' => null,
        'logo_negatif_media' => null,
        'icone_media' => null,
        'raison_sociale' => 'APPOLO',
        'adresse' => '151 rue du Poumet, 64170 Artix',
        'telephone' => '05 47 92 89 02',
        'email' => 'bernard@appolo.fr',
        'carte_url' => null,
        // Données structurées de l'entreprise : année de création et zones desservies (villes, départements, régions).
        'annee_creation' => null,
        'zones_desservies' => null,
        'linkedin' => null,
        'facebook' => null,
        'instagram' => null,
        'youtube' => null,
        // Fiche Google Business d'APPOLO (lien stable par identifiant Knowledge Graph), reliée au site par sameAs.
        'google_business' => 'https://www.google.com/search?kgmid=/g/1tc_gl7y',
        'mesure_audience' => null,
        // Appli présentée par le site (lien « Se connecter » des menus), facultative.
        'app_nom' => null,
        'app_url' => null,
        'connexion_url' => null,
        // Logiciel présenté (données structurées SoftwareApplication), produit seulement si la description est remplie.
        'logiciel_description' => null,
        'offre_prix' => null,
        'offre_description' => null,
        // Guides : catégories, auteur par défaut, titre de la rubrique, appel à l'action sous chaque guide.
        'guides_titre' => 'Guides',
        // Nom de la rubrique (fil d'Ariane, liens) et adresse : « actualites » donne /actualites et /actualites/{article}.
        'guides_nom' => 'Guides',
        'guides_chemin' => 'guides',
        // Avertissement montré à l'arrivée sur le site, une fois par visite (vide : rien), et texte de son bouton.
        'avertissement_texte' => null,
        'avertissement_bouton' => 'J\'ai compris',
        'guides_intro' => null,
        'guides_categories' => [['cle' => 'conseils', 'libelle' => 'Conseils']],
        'guides_auteur' => null,
        'guides_appel' => null,
        // Liste des guides : titre et description pour les moteurs (vides : le titre de la rubrique, la présentation),
        // appel propre (vide : celui des guides).
        'guides_titre_seo' => null,
        'guides_description' => null,
        'guides_appel_liste' => null,
        // En-tête des pages sans visuel : « colonne » (titre et chapô dans une colonne de lecture) ou « large » (toute
        // la largeur, comme une réalisation ; le texte qui suit s'élargit aussi).
        'pages_entete' => 'colonne',
        'entete_sombre' => false,
        // Captures d'écran agrandies au clic (site OSCAR).
        'captures_agrandir' => false,
        // Titres, textes et photos animés à leur arrivée à l'écran (dist/js/animations.js).
        'animations' => false,
        // Mise en page d'un guide : « encadre » (repères dans un encadré à côté des premiers textes), « colonne » ou « article » (sommaire à côté).
        'guides_mise_en_page' => 'encadre',
        // Phrase de la case de consentement des formulaires ; vide : la phrase du CMS.
        'formulaires_consentement' => null,
        // Réalisations (portfolio) : rubrique activée ou non, titre, présentation, services, appel à l'action.
        'realisations_actives' => false,
        'realisations_titre' => 'Réalisations',
        'realisations_intro' => null,
        'realisations_services' => null,
        'realisations_appel' => null,
        // Thème (préréglage, mode, couleurs remplacées, polices, arrondis) : voir Support\Theme.
        'theme' => null,
        // Blocs proposés aux rédacteurs : liste de noms de blocs, null pour tous.
        'blocs' => null,
        'image_partage_media' => null,
        'media_max_mo' => 20,
        // Formulaires et liaisons (Support\Integrations) : APPOLO Gestion, destinataires des demandes (séparés par des
        // virgules). Les secrets (gestion_secret, pagespeed_key) sont chiffrés à part, hors de ce tableau.
        'gestion_url' => null,
        // Application reliée (destination « appli » des formulaires, ex. portail.pro) : nom affiché et adresse ; secret à part.
        'appli_nom' => null,
        'appli_url' => null,
        'gestion_source' => null,
        'demandes_destinataires' => null,
        // Module Diagnostic offert (Support\Modules) : activé ou non, délai de rappel annoncé, diagnostics par e-mail et par jour.
        'diagnostic_actif' => false,
        'diagnostic_rappel' => 'sous 48 h ouvrées',
        'diagnostic_par_email' => 3,
        // Module Boutique (Support\Modules, Boutique\*) : activé ou non, adresse d'APPOLO Gestion (jeton à part,
        // chiffré), titre et présentation de la rubrique /boutique, lien du bouton de commande tant que le panier n'est pas là.
        'boutique_active' => false,
        'boutique_url' => null,
        'boutique_titre' => 'Boutique',
        'boutique_intro' => null,
        'boutique_surtitre' => null,
        'boutique_visuel_media' => null,
        'boutique_visuel_2_media' => null,
        'boutique_tuiles_titre' => null,
        'boutique_lien_commande' => '/contact',
        'boutique_cgv' => '/conditions-generales-de-vente',
        'boutique_mention_pro' => 'Prix réservé aux professionnels : demandez l\'ouverture de votre compte pro.',
        'espace_pro_accroche' => null,
        'espace_pro_avantages' => null,
        'boutique_atouts' => "Paiement sécurisé par carte bancaire\nExpédition en France métropolitaine\nFacture envoyée par e-mail",
    ];

    /** Nom du site, repris partout (titre des pages, partage, e-mails, admin). */
    public static function siteName(): string
    {
        return (string) (self::get('nom_site') ?: 'Mon site');
    }

    /**
     * Appel à l'action affiché sous les guides (Configuration › Rubriques › Guides), au format du bloc « Appel à l'action ».
     *
     * @return array<string, mixed>|null
     */
    public static function realisationsAppel(): ?array
    {
        $appel = self::get('realisations_appel');

        return is_array($appel) && filled($appel['titre'] ?? null) ? $appel : null;
    }

    public static function guidesAppel(bool $liste = false): ?array
    {
        $propre = $liste ? self::get('guides_appel_liste') : null;
        $appel = is_array($propre) && filled($propre['titre'] ?? null) ? $propre : self::get('guides_appel');

        return is_array($appel) && filled($appel['titre'] ?? null) ? $appel : null;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings', fn () => self::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? self::DEFAULTS[$key] ?? null;
    }

    /** @param array<string, mixed> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings');
    }

    /** @return array<string, mixed> */
    public static function values(): array
    {
        $saved = self::query()->pluck('value', 'key')->all();

        return array_merge(self::DEFAULTS, array_intersect_key($saved, self::DEFAULTS));
    }
}
