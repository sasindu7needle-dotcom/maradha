<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Headers that tell browsers to refuse framing, type guessing and unused features. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach ([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            // Ticket links are signed: their full address must not reach other sites.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // The gate scans tickets with the camera. Nothing else is needed.
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=()',
            'Content-Security-Policy' => "base-uri 'self'; object-src 'none'; frame-ancestors 'none'",
        ] as $name => $value) {
            $response->headers->set($name, $value);
        }

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=15552000');
        }

        // Staff pages show personal data: the Back button must not bring them back after signing out.
        if ($request->is('admin', 'admin/*', 'gate', 'gate/*', 'my-ticket', 'my-ticket/*', 'reserve/*', '*/my-ticket', '*/my-ticket/*', '*/reserve/*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
