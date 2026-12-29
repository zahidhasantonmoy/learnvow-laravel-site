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

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Prevent bfcache from exposing authenticated/private pages when pressing Back after logout
        $isPrivatePath = $request->is(
            'author*',
            'bn/author*',
            'en/author*',
            'account*',
            'bn/account*',
            'en/account*',
            'my-library*',
            'bn/my-library*',
            'en/my-library*',
            'wallet*',
            'orders*',
            'admin*',
            'print-partner*',
            'support*'
        );

        if (auth()->check() || $isPrivatePath) {
            if (! str_contains((string) $response->headers->get('Cache-Control'), 'no-store')) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            }
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        if ($request->isSecure() || str_starts_with((string) config('app.url'), 'https://')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (function_exists('header_remove') && ! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
