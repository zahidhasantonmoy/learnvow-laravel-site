<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\DeterministicInitialsAvatarProvider;
use App\Filament\PrintPartner\Pages\PartnerProfilePage;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\RedirectWrongRoleOnPartnerLogin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * External Print Partner panel:
 * strictly scoped to assigned print orders, completed history, and partner profile.
 */
class PrintPartnerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('print-partner')
            ->path('print-partner')
            ->brandName('LearnVow Print Partner')
            ->login()
            ->defaultAvatarProvider(DeterministicInitialsAvatarProvider::class)
            ->userMenuItems([
                MenuItem::make()
                    ->label(fn (): string => (string) (auth()->user()?->email ?? ''))
                    ->icon('heroicon-o-envelope')
                    ->url(fn (): string => PartnerProfilePage::getUrl()),
            ])
            ->colors([
                'primary' => Color::hex('#14304A'),
                'warning' => Color::hex('#D97706'),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(<<<'HTML'
<style>
@font-face {
    font-family: 'Noto Sans Bengali';
    src: url('/fonts/noto-sans-bengali-bengali-400-normal.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
}
:root, body, .fi-body {
    font-family: 'Inter', 'Noto Sans Bengali', ui-sans-serif, system-ui, sans-serif !important;
}
</style>
HTML),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                function (): HtmlString {
                    $isBn = app()->getLocale() === 'bn';
                    $nextLocale = $isBn ? 'en' : 'bn';
                    $label = $isBn ? 'EN' : 'বাংলা';
                    $csrf = csrf_token();
                    $action = e(route('locale.switch'));
                    $redirect = e(request()->getRequestUri());

                    return new HtmlString(
                        '<form method="POST" action="'.$action.'" class="inline-flex items-center mr-2">'
                        .'<input type="hidden" name="_token" value="'.$csrf.'">'
                        .'<input type="hidden" name="locale" value="'.$nextLocale.'">'
                        .'<input type="hidden" name="redirect" value="'.$redirect.'">'
                        .'<button type="submit" aria-label="Switch language" class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">'
                        .$label
                        .'</button></form>'
                    );
                },
            )
            ->discoverResources(in: app_path('Filament/PrintPartner/Resources'), for: 'App\Filament\PrintPartner\Resources')
            ->discoverPages(in: app_path('Filament/PrintPartner/Pages'), for: 'App\Filament\PrintPartner\Pages')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                SecurityHeaders::class,
                SetLocale::class,
                RedirectWrongRoleOnPartnerLogin::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureAccountIsActive::class,
            ]);
    }
}
