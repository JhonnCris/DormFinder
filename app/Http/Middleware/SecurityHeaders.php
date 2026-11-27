<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * What the pages load: our own files, Leaflet from unpkg, fonts from Google, map tiles from OpenStreetMap,
     * address search from Nominatim, and listing photos from any https site (owners paste links).
     * 'unsafe-inline' stays for scripts and styles because the pages use small inline blocks and Leaflet sets inline styles.
     */
    private const CSP = "default-src 'self'; "
        ."script-src 'self' 'unsafe-inline' https://unpkg.com; "
        ."style-src 'self' 'unsafe-inline' https://unpkg.com https://fonts.googleapis.com; "
        ."font-src https://fonts.gstatic.com; "
        ."img-src 'self' data: blob: https:; "
        ."connect-src 'self' https://nominatim.openstreetmap.org; "
        ."worker-src 'self'; manifest-src 'self'; "
        ."object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');

        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Content-Security-Policy', self::CSP);
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
