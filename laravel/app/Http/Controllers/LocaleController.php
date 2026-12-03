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

    public function toggleNumerals(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bn_digits' => ['required', 'in:0,1'],
            'redirect' => ['nullable', 'string', 'max:2048'],
        ]);

        Cookie::queue(
            Cookie::make(
                name: 'learnvow_bn_digits',
                value: $validated['bn_digits'],
                minutes: 60 * 24 * 365,
                path: '/',
                httpOnly: false,
                sameSite: 'lax',
            )
        );

        $redirect = $validated['redirect'] ?? '/';
        if (! is_string($redirect) || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/';
        }

        return redirect()->to($redirect);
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
        } elseif (preg_match('#^/(books|search|categories|authors|help|legal|blog|series|clubs|royalty-policy|publishing-guide)(/|$)#', $parsedPath)) {
            $rewrittenPath = "/{$locale}{$parsedPath}";
        } else {
            $rewrittenPath = $parsedPath;
        }

        return $query ? "{$rewrittenPath}?{$query}" : $rewrittenPath;
    }
}
