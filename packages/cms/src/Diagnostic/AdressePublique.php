<?php

namespace Appolo\Cms\Diagnostic;

use Closure;

/**
 * Garde-fou du diagnostic : on n'analyse qu'une adresse web publique (http ou https, ports 80 et 443), dont toutes
 * les adresses IP sont publiques. Une adresse interne (127.0.0.1, 10.x, 192.168.x, métadonnées du cloud…) est
 * refusée, à chaque redirection comme au départ. La connexion se fait ensuite sur l'IP vérifiée (épinglée).
 */
class AdressePublique
{
    /** Résolution DNS remplaçable dans les tests : fn (string $hote): list<string>. */
    public static ?Closure $resolveur = null;

    /** Met une saisie au propre : « exemple.fr » devient « https://exemple.fr/ ». Null si ce n'est pas une adresse web. */
    public static function normaliser(string $saisie): ?string
    {
        $url = trim($saisie);
        if ($url === '' || mb_strlen($url) > 400 || preg_match('/\s/', $url)) {
            return null;
        }
        if (! preg_match('~^https?://~i', $url)) {
            $url = 'https://'.$url;
        }
        $parts = parse_url($url);
        $hote = strtolower((string) ($parts['host'] ?? ''));
        if (! $parts || $hote === '' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        if (! filter_var($hote, FILTER_VALIDATE_IP) && ! preg_match('/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $hote)) {
            return null;
        }

        return strtolower($parts['scheme']).'://'.$hote.(isset($parts['port']) ? ':'.$parts['port'] : '').($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    /**
     * IP publique sur laquelle se connecter pour cette adresse, ou null si l'adresse est refusée.
     */
    public static function ip(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $port = $parts['port'] ?? null;
        if (! in_array($scheme, ['http', 'https'], true) || ($port !== null && ! in_array((int) $port, [80, 443], true))) {
            return null;
        }
        $hote = strtolower((string) ($parts['host'] ?? ''));
        $ips = filter_var($hote, FILTER_VALIDATE_IP) ? [$hote] : self::resoudre($hote);
        if ($ips === [] || in_array(false, array_map([self::class, 'publique'], $ips), true)) {
            return null;
        }

        return $ips[0];
    }

    public static function publique(string $ip): bool
    {
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    /** @return list<string> */
    private static function resoudre(string $hote): array
    {
        if (self::$resolveur) {
            return array_values((self::$resolveur)($hote));
        }
        $ips = [];
        foreach ([DNS_A, DNS_AAAA] as $type) {
            foreach (@dns_get_record($hote, $type) ?: [] as $r) {
                $ips[] = $r['ip'] ?? $r['ipv6'] ?? null;
            }
        }

        $ips = array_filter($ips) ?: (gethostbynamel($hote) ?: []);

        return array_values(array_unique($ips));
    }
}
