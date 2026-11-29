<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $supported = config('learnvow.supported_locales', ['en', 'bn']);
        $cookieName = config('learnvow.locale_cookie', 'learnvow_locale');

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in($supported)],
            'redirect' => ['nullable', 'string', 'max:2048'],
        ]);

        $locale = $validated['locale'];

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $locale])->save();
        }

        Cookie::queue(
            Cookie::make(
                name: $cookieName,
                value: $locale,
                minutes: 60 * 24 * 365,
                path: '/',
                httpOnly: false,
                sameSite: 'lax',
            )
        );

        $target = $this->resolveRedirectTarget($validated['redirect'] ?? null, $locale, $supported);

        return redirect()->to($target);
    }

    /**
     * @param  array<int, string>  $supported
     */
    private function resolveRedirectTarget(?string $redirect, string $locale, array $supported): string
    {
        if (! is_string($redirect) || $redirect === '' || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            return "/{$locale}";
        }

        $parsedPath = parse_url($redirect, PHP_URL_PATH) ?: '/';
        $query = parse_url($redirect, PHP_URL_QUERY);

        $pattern = '#^/('.implode('|', array_map('preg_quote', $supported)).')(/|$)#';

        if (preg_match($pattern, $parsedPath)) {
            $rewrittenPath = preg_replace($pattern, "/{$locale}$2", $parsedPath, 1);
        } elseif ($parsedPath === '/') {
            $rewrittenPath = "/{$locale}";
        } else {
            $rewrittenPath = $parsedPath;
        }

        return $query ? "{$rewrittenPath}?{$query}" : $rewrittenPath;
    }
}
