<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class ContentSecurityPolicy
{
    /**
     * Send a Content-Security-Policy with a per-request script nonce. Vite,
     * Livewire and Flux read the nonce from the Vite facade.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        // The Vite dev server and Laravel's debug page need a looser policy
        // than production, so local development goes without one.
        if (app()->isLocal()) {
            return $response;
        }

        $directives = [
            "default-src 'self'",
            // 'unsafe-eval': Alpine (bundled with Livewire) evaluates attribute expressions.
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'",
            // 'unsafe-inline': style="" attributes, and styles injected by Alpine, Flux and Livewire.
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        $response->headers->set('Content-Security-Policy', implode('; ', $directives));

        return $response;
    }
}
