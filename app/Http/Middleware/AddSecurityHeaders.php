<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=()'
        );

        $response->headers->set(
            'Content-Security-Policy-Report-Only',
            implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "object-src 'none'",
                "frame-ancestors 'self'",
                "form-action 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
                "font-src 'self' https://fonts.bunny.net data:",
                "img-src 'self' data: blob:",
                "connect-src 'self' ws: wss:",
                "frame-src 'self'",
                "media-src 'self'",
                "worker-src 'self' blob:",
            ])
        );

        if ($request->routeIs('directory', 'statistics', 'sitemap', 'member-profiles.show', 'member-profiles.card', 'property-reviews.show', 'messages.*', 'account.profiles.private-image')) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }

        if ($request->routeIs('onboarding.*', 'permission-agreements.*', 'owner-offers.*', 'account.permissions.*', 'landowner-permissions.*')) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
