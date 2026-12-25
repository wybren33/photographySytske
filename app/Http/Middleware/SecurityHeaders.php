<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Beveiligingsheaders op elke pagina. De Content-Security-Policy laat alleen
 * eigen scripts toe: een inline <script> werkt alleen met
 * nonce="{{ Vite::cspNonce() }}", en onclick="..." werkt niet.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), geolocation=(), microphone=(), payment=()',
        ]);

        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // `npm run dev` laadt scripts vanaf een ander adres, en de foutpagina van
        // Laravel met APP_DEBUG=true heeft eigen scripts zonder nonce.
        $isDebugPage = config('app.debug') && $response->isServerError();

        if (! Vite::isRunningHot() && ! $isDebugPage) {
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                // Alpine (menu's in het beheer) heeft unsafe-eval nodig.
                "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data:",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]));
        }

        return $response;
    }
}
