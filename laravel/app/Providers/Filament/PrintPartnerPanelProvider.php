<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\DeterministicInitialsAvatarProvider;
use App\Filament\PrintPartner\Pages\PartnerProfilePage;
use App\Filament\PrintPartner\Pages\PartnerSecurityProfile;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\RedirectWrongRoleOnPartnerLogin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Filament\Auth\MultiFactor\App\AppAuthentication;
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
            ->brandName(fn (): string => app()->getLocale() === 'bn' ? 'LearnVow প্রিন্ট পার্টনার' : 'LearnVow Print Partner')
            ->brandLogo(fn () => view('filament.print-partner.brand-logo'))
            ->brandLogoHeight('2rem')
            ->login()
            ->profile(PartnerSecurityProfile::class)
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: false)
            ->defaultAvatarProvider(DeterministicInitialsAvatarProvider::class)
            ->userMenuItems([
                MenuItem::make()
                    ->label(fn (): string => (string) (auth()->user()?->email ?? ''))
                    ->icon('heroicon-o-envelope')
                    ->url(fn (): string => PartnerProfilePage::getUrl()),
            ])
            ->colors([
                'primary' => Color::hex('#0F5C73'),
                'info' => Color::hex('#5B6AD0'),
                'success' => Color::hex('#0F766E'),
                'warning' => Color::hex('#B45309'),
                'danger' => Color::hex('#DC2626'),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.components.quiet-daylight-styles'),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.components.topbar-locale-switcher'),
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
