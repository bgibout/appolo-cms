<?php

namespace Appolo\Cms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une seule adresse par page : sans www → www et http → https (301) quand CANONICAL_HOST est défini (production),
 * avec les en-têtes de sécurité usuels (HSTS, nosniff, referrer, cadre).
 * Hors production, toutes les pages portent X-Robots-Tag: noindex pour qu'une préproduction ne soit jamais indexée.
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = config('cms.canonical_host');
        $enforce = is_string($canonical) && $canonical !== '' && ! $request->is('up', '_cms/*');
        if ($enforce && ($request->getHost() !== $canonical || ! $request->isSecure())) {
            return redirect()->to('https://'.$canonical.$request->getRequestUri(), 301);
        }

        $response = $next($request);

        if ($enforce) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        if (! app()->isProduction()) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
