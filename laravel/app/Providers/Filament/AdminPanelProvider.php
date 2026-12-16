<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\DeterministicInitialsAvatarProvider;
use App\Filament\Widgets\AdminOperationsStatsWidget;
use App\Filament\Widgets\SuperAdminAnalyticsWidget;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('LearnVow Admin')
            ->brandLogo(fn () => view('filament.components.brand-logo'))
            ->brandLogoHeight('2rem')
            ->login()
            ->profile()
            ->defaultAvatarProvider(DeterministicInitialsAvatarProvider::class)
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: false)
            ->colors([
                'primary' => Color::hex('#0F5C73'),
                'info' => Color::hex('#5B6AD0'),
                'success' => Color::hex('#0F766E'),
                'warning' => Color::hex('#B45309'),
                'danger' => Color::hex('#DC2626'),
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.components.topbar-locale-switcher'),
            )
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
@font-face {
    font-family: 'Noto Sans Bengali';
    src: url('/fonts/noto-sans-bengali-bengali-500-normal.woff2') format('woff2');
    font-weight: 500;
    font-style: normal;
    font-display: swap;
}
@font-face {
    font-family: 'Noto Sans Bengali';
    src: url('/fonts/noto-sans-bengali-bengali-600-normal.woff2') format('woff2');
    font-weight: 600;
    font-style: normal;
    font-display: swap;
}
@font-face {
    font-family: 'Noto Sans Bengali';
    src: url('/fonts/noto-sans-bengali-bengali-700-normal.woff2') format('woff2');
    font-weight: 700;
    font-style: normal;
    font-display: swap;
}
:root {
    --lv-canvas: #F6F8FA;
    --lv-surface: #FFFFFF;
    --lv-surface-mist: #EDF2F6;
    --lv-border: #DCE4EC;
    --lv-ink: #111827;
    --lv-ink-muted: #526071;
    --lv-primary: #0F5C73;
    --lv-primary-hover: #0B4759;
    --lv-primary-soft: #E6F3F7;
    --lv-secondary: #5B6AD0;
    --lv-secondary-soft: #EEF0FC;
}
.dark {
    --lv-canvas: #0B1117;
    --lv-surface: #121B24;
    --lv-surface-mist: #1A2633;
    --lv-border: #22303D;
    --lv-ink: #ECF2F8;
    --lv-ink-muted: #93A6B8;
    --lv-primary: #56C2DE;
    --lv-primary-hover: #7BD0E6;
    --lv-primary-soft: #103A48;
    --lv-secondary: #9AA6F8;
    --lv-secondary-soft: #222959;
}
:root, body, .fi-body {
    font-family: 'Inter', 'Noto Sans Bengali', ui-sans-serif, system-ui, sans-serif !important;
    background-color: var(--lv-canvas) !important;
    color: var(--lv-ink);
}
.lv-mono, code, pre {
    font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.fi-topbar nav {
    background-color: var(--lv-surface) !important;
    border-bottom: 1px solid var(--lv-border) !important;
    box-shadow: none !important;
}
.fi-sidebar {
    background-color: var(--lv-surface) !important;
    border-right: 1px solid var(--lv-border) !important;
}
.fi-sidebar-item-active > a {
    background-color: var(--lv-primary-soft) !important;
    color: var(--lv-primary) !important;
    border-radius: 0.75rem;
}
.fi-section, .fi-ta-ctn, .fi-wi-stats-overview-stat, .lv-card {
    background-color: var(--lv-surface) !important;
    border: 1px solid var(--lv-border) !important;
    border-radius: 14px !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03) !important;
}
.fi-modal-heading {
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    line-height: 1.35 !important;
}
@media (max-width: 640px) {
    .fi-main {
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
    }
    .fi-ta-ctn {
        overflow-x: auto !important;
    }
}
</style>
HTML),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                AdminOperationsStatsWidget::class,
                SuperAdminAnalyticsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                SetLocale::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                SecurityHeaders::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureAccountIsActive::class,
            ]);
    }
}
