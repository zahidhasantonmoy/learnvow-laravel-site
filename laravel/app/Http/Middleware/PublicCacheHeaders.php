<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds performance-friendly public Cache-Control headers for anonymous catalog & legal pages
 * while ensuring authenticated or private responses remain private, no-store.
 */
class PublicCacheHeaders
{
    public function handle(Request $request, Closure $next, int $maxAge = 60): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $request->user() === null && $response->getStatusCode() === 200) {
            $response->headers->set('Cache-Control', "public, max-age={$maxAge}, stale-while-revalidate=300");
            $response->headers->set('Vary', 'Accept-Encoding, Cookie');
        }

        return $response;
    }
}
