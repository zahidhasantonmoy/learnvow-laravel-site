<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureApprovedAuthor;
use App\Http\Middleware\EnsureDeviceIdHeader;
use App\Http\Middleware\EnsureEmailIsVerifiedForPurchase;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\EnsurePremiumAccess;
use App\Http\Middleware\PublicCacheHeaders;
use App\Http\Middleware\ReaderSecurityHeaders;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\VerifyGatewaySignature;
use App\Http\Middleware\VerifyMetaWebhookSignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        $middleware->web(append: [
            SecurityHeaders::class,
            SetLocale::class,
            EnsureAccountIsActive::class,
        ]);

        $middleware->api(append: [
            SecurityHeaders::class,
            EnsureAccountIsActive::class,
        ]);

        $middleware->alias([
            'set-locale' => SetLocale::class,
            'account.active' => EnsureAccountIsActive::class,
            'device.header' => EnsureDeviceIdHeader::class,
            'verified.purchase' => EnsureEmailIsVerifiedForPurchase::class,
            'author.approved' => EnsureApprovedAuthor::class,
            'premium.active' => EnsurePremiumAccess::class,
            'reader.headers' => ReaderSecurityHeaders::class,
            'feature' => EnsureFeatureEnabled::class,
            'public.cache' => PublicCacheHeaders::class,
            'gateway.hmac' => VerifyGatewaySignature::class,
            'meta.webhook' => VerifyMetaWebhookSignature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (\Illuminate\Http\Request $request, \Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
