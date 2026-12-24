<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');

        // Vite dev server (npm run dev) is a separate origin; allow it only locally.
        $vite = app()->environment('local') ? ' http://127.0.0.1:5173 http://localhost:5173' : '';
        $viteWs = app()->environment('local') ? ' ws://127.0.0.1:5173 ws://localhost:5173' : '';

        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net{$vite}; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.bunny.net{$vite}; img-src 'self' data: https://ui-avatars.com; connect-src 'self' https://cdn.jsdelivr.net{$vite}{$viteWs}; font-src 'self' https://cdn.jsdelivr.net https://fonts.bunny.net{$vite}; frame-src 'none';");
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}