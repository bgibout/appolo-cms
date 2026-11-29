<?php

namespace Appolo\Cms\Distribution;

use RuntimeException;

/**
 * Signature Ed25519 (sodium) des archives d'APPOLO CMS. La CI signe la fiche de chaque version (version et empreinte
 * SHA-256 de l'archive) avec la clé privée gardée dans le secret CMS_CLE_SIGNATURE ; chaque site vérifie avec la clé
 * publique livrée dans le paquet. Une archive non signée, mal signée ou à l'empreinte différente est refusée.
 */
class Signature
{
    public static function clePublique(): string
    {
        // Les tests signent avec une clé jetable ; en dehors des tests, seule la clé livrée compte.
        if (app()->environment('testing') && filled($cle = config('cms.distribution.cle_publique_test'))) {
            return (string) $cle;
        }

        return trim((string) file_get_contents(dirname(__DIR__, 2).'/resources/distribution/cle-publique.txt'));
    }

    /** Message signé : ce qu'une fiche engage (nom du produit, version, empreinte de l'archive). */
    public static function message(string $version, string $sha256): string
    {
        return "appolo-cms\n$version\n$sha256";
    }

    public static function signer(string $version, string $sha256, string $clePrivee): string
    {
        return base64_encode(sodium_crypto_sign_detached(self::message($version, $sha256), self::decoder($clePrivee, SODIUM_CRYPTO_SIGN_SECRETKEYBYTES)));
    }

    public static function valide(string $version, string $sha256, string $signature): bool
    {
        $sig = base64_decode($signature, true);
        if ($sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES || ! preg_match('/^[a-f0-9]{64}$/', $sha256)) {
            return false;
        }

        return sodium_crypto_sign_verify_detached($sig, self::message($version, $sha256), self::decoder(self::clePublique(), SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES));
    }

    /** Contrôle complet d'une archive téléchargée : signature de la fiche, puis empreinte du fichier. */
    public static function verifierArchive(array $fiche, string $fichier): void
    {
        if (! self::valide((string) ($fiche['version'] ?? ''), (string) ($fiche['sha256'] ?? ''), (string) ($fiche['signature'] ?? ''))) {
            throw new RuntimeException('Signature de la version '.($fiche['version'] ?? '?').' invalide : archive refusée.');
        }
        if (! hash_equals((string) $fiche['sha256'], hash_file('sha256', $fichier))) {
            throw new RuntimeException('Empreinte de l\'archive différente de la fiche signée : archive refusée.');
        }
    }

    private static function decoder(string $cle, int $longueur): string
    {
        $brut = base64_decode(trim($cle), true);
        if ($brut === false || strlen($brut) !== $longueur) {
            throw new RuntimeException('Clé de signature illisible.');
        }

        return $brut;
    }
}
