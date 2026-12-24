<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Caches anonymous catalog & legal pages for speed, but only in the visitor own browser
 * whenever the response carries a session cookie — a shared cache must never be able to
 * replay one visitor session cookie or CSRF token to another.
 */
class PublicCacheHeaders
{
    public function handle(Request $request, Closure $next, int $maxAge = 60): Response
    {
        $response = $next($request);

        // A response that carries a session cookie must NEVER be stored in a shared cache:
        // a CDN would replay one visitor's session cookie and the CSRF token embedded in the
        // HTML to every other cookie-less visitor (session fixation + CSRF-token reuse).
        //
        // StartSession and AddQueuedCookiesToResponse attach their cookies further out in the
        // pipeline than this middleware, so the headers are not populated yet — ask the
        // request whether a session was started instead of inspecting Set-Cookie.
        $carriesCookie = ($request->hasSession() && $request->session()->isStarted())
            || count($response->headers->getCookies()) > 0
            || $response->headers->has('Set-Cookie');

        $isAnonymousGet = $request->isMethod('GET')
            && $request->user() === null
            && $response->getStatusCode() === 200;

        $isPubliclyCacheable = $isAnonymousGet && ! $carriesCookie;

        if ($isPubliclyCacheable) {
            $response->headers->set('Cache-Control', "public, max-age={$maxAge}, stale-while-revalidate=300");
        } elseif ($isAnonymousGet) {
            // Still worth caching in the visitor's own browser (repeat views, Back button),
            // just never in a cache shared between visitors.
            $response->headers->set('Cache-Control', "private, max-age={$maxAge}");
        } elseif ($request->user() === null) {
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
        }

        $this->appendVary($response, ['Accept-Encoding', 'Cookie']);

        return $response;
    }

    /**
     * Merge into Vary instead of overwriting it, so headers set further down the stack survive.
     *
     * @param  array<int, string>  $fields
     */
    private function appendVary(Response $response, array $fields): void
    {
        $existing = array_filter(array_map(
            'trim',
            explode(',', (string) $response->headers->get('Vary', ''))
        ));

        foreach ($fields as $field) {
            if (! in_array(strtolower($field), array_map('strtolower', $existing), true)) {
                $existing[] = $field;
            }
        }

        $response->headers->set('Vary', implode(', ', $existing));
    }
}
