<?php

namespace Appolo\Cms\Support;

use Appolo\Cms\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Liaisons du site, réglées en admin (Configuration › Formulaires et liaisons, Configuration › Modules) : APPOLO
 * Gestion, application reliée, destinataires des demandes, clé PageSpeed, délai de rappel du diagnostic. Le réglage de l'admin l'emporte ;
 * vide, on reprend l'ancienne valeur du fichier .env (config/cms.php) s'il y en a une. Les secrets sont chiffrés en
 * base (clé de l'application) et ne sont jamais réaffichés. Rien de tout cela ne part dans un paquet de site.
 */
class Integrations
{
    /** Réglages propres à l'installation, jamais exportés. */
    public const CLES = ['gestion_url', 'gestion_secret', 'gestion_source', 'demandes_destinataires', 'pagespeed_key', 'appli_nom', 'appli_url', 'appli_secret', 'boutique_url', 'boutique_jeton', 'boutique_webhook_secret'];

    /** Réglages secrets : chiffrés, jamais réaffichés dans l'admin. */
    public const SECRETS = ['gestion_secret', 'pagespeed_key', 'appli_secret', 'boutique_jeton', 'boutique_webhook_secret'];

    public static function gestionUrl(): ?string
    {
        return self::texte('gestion_url') ?? (filled($v = config('cms.gestion.url')) ? (string) $v : null);
    }

    public static function gestionSecret(): ?string
    {
        return self::secret('gestion_secret') ?? (filled($v = config('cms.gestion.secret')) ? (string) $v : null);
    }

    /** Source des demandes dans Gestion : réglée, sinon le domaine du site. */
    public static function gestionSource(): string
    {
        return self::texte('gestion_source') ?? (string) (config('cms.gestion.source') ?: parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    /** Application reliée (destination « appli » des formulaires) : adresse de réception, secret, nom affiché. */
    public static function appliUrl(): ?string
    {
        return self::texte('appli_url');
    }

    public static function appliSecret(): ?string
    {
        return self::secret('appli_secret');
    }

    public static function appliNom(): string
    {
        return self::texte('appli_nom') ?? 'Application reliée';
    }

    /** @return list<string> destinataires des demandes par e-mail (copie de secours de Gestion) */
    public static function destinataires(): array
    {
        $liste = array_values(array_filter(array_map('trim', explode(',', (string) Setting::get('demandes_destinataires'))), 'filled'));

        return $liste ?: array_values(array_filter((array) config('cms.demandes_destinataires'), 'filled')) ?: [(string) Setting::get('email')];
    }

    public static function pageSpeedKey(): ?string
    {
        return self::secret('pagespeed_key') ?? (filled($v = config('cms.diagnostic.pagespeed_key')) ? (string) $v : null);
    }

    /** Délai de rappel annoncé au visiteur après un diagnostic (« sous 48 h ouvrées »). */
    public static function rappel(): string
    {
        $texte = self::texte('diagnostic_rappel') ?? (string) (config('cms.diagnostic.rappel') ?: 'sous 48 h ouvrées');

        // Espace insécable après un nombre : « 48 h » ne se coupe jamais en fin de ligne.
        return (string) preg_replace('/(\d)\s+/u', "$1\u{00A0}", $texte);
    }

    /** Diagnostics par adresse e-mail et par jour. */
    public static function diagnosticsParEmail(): int
    {
        return max(1, (int) (Setting::get('diagnostic_par_email') ?: config('cms.diagnostic.par_email') ?: 3));
    }

    /** Boutique : adresse d'APPOLO Gestion (sans chemin) et jeton de l'application « boutique » de la gestion. */
    public static function boutiqueUrl(): ?string
    {
        $url = self::texte('boutique_url');

        return $url ? rtrim($url, '/') : null;
    }

    public static function boutiqueJeton(): ?string
    {
        return self::secret('boutique_jeton');
    }

    /** Secret des webhooks de l'application dans la gestion (décisions sur les comptes pros). */
    public static function boutiqueWebhookSecret(): ?string
    {
        return self::secret('boutique_webhook_secret');
    }

    public static function aSecret(string $cle): bool
    {
        return filled(Setting::get($cle));
    }

    /** Enregistre (chiffré) ou efface un secret. */
    public static function enregistrerSecret(string $cle, ?string $valeur): void
    {
        abort_unless(in_array($cle, self::SECRETS, true), 500);
        Setting::put([$cle => filled($valeur) ? Crypt::encryptString(trim((string) $valeur)) : null]);
    }

    private static function secret(string $cle): ?string
    {
        $chiffre = Setting::get($cle);
        if (! is_string($chiffre) || $chiffre === '') {
            return null;
        }
        try {
            return Crypt::decryptString($chiffre);
        } catch (DecryptException) {
            // Clé d'application changée : le secret est illisible, il faut le ressaisir.
            return null;
        }
    }

    private static function texte(string $cle): ?string
    {
        $v = Setting::get($cle);

        return is_string($v) && trim($v) !== '' ? trim($v) : null;
    }
}
