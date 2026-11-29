<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole('super-admin') ? true : null;
        });

        RateLimiter::for('auth', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('otp', function (Request $request): array {
            return [
                Limit::perMinute(3)->by('otp-phone:'.$request->input('phone', 'unknown')),
                Limit::perMinute(10)->by('otp-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('payments', function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('chapters', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip()));
        });
    }
}
