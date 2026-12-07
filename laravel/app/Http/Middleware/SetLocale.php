<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Resolve UI locale strictly by priority (NEVER by IP):
     * 1. Explicit URL locale prefix (/en/... or /bn/...)
     * 2. Authenticated user's saved locale preference
     * 3. Explicit language-choice cookie (learnvow_locale)
     * 4. Browser Accept-Language header
     * 5. Fallback: English (en)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('learnvow.supported_locales', ['en', 'bn']);
        $default = config('learnvow.default_locale', 'en');
        $cookieName = config('learnvow.locale_cookie', 'learnvow_locale');

        $locale = null;

        $routeLocale = $request->route('locale');
        if (is_string($routeLocale) && in_array($routeLocale, $supported, true)) {
            $locale = $routeLocale;
            \Illuminate\Support\Facades\Cookie::queue($cookieName, $locale, 60 * 24 * 365);
        }

        if ($locale === null) {
            $userLocale = $request->user()?->locale;
            if (is_string($userLocale) && in_array($userLocale, $supported, true)) {
                $locale = $userLocale;
            }
        }

        if ($locale === null) {
            $cookieLocale = $request->cookie($cookieName);
            if (is_string($cookieLocale) && in_array($cookieLocale, $supported, true)) {
                $locale = $cookieLocale;
            }
        }

        if ($locale === null && $request->headers->has('Accept-Language')) {
            $preferred = $request->getPreferredLanguage($supported);
            if (is_string($preferred) && in_array($preferred, $supported, true)) {
                $locale = $preferred;
            }
        }

        $locale ??= $default;

        App::setLocale($locale);
        URL::defaults(['locale' => $locale]);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }
}
