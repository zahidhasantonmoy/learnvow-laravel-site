<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Prevents cross-panel stale `url.intended` redirects (e.g. a print-partner URL
 * cached in a shared browser session sending an Admin to a 403 after /admin/login).
 */
class PanelSafeLoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse | Redirector
    {
        $panel = Filament::getCurrentPanel();
        $panelPrefix = '/'.trim((string) ($panel?->getPath() ?? 'admin'), '/');
        $intended = session()->get('url.intended');

        if (is_string($intended) && $intended !== '') {
            $intendedPath = (string) (parse_url($intended, PHP_URL_PATH) ?? '');
            $matchesPanel = $intendedPath === $panelPrefix
                || str_starts_with($intendedPath, $panelPrefix.'/');

            if (! $matchesPanel) {
                session()->forget('url.intended');
            }
        }

        return redirect()->intended(Filament::getUrl());
    }
}
