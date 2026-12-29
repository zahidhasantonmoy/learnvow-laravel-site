<?php

namespace App\Providers;

use App\Http\Responses\PanelSafeLoginResponse;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorPayout;
use App\Models\Banner;
use App\Models\Book;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Device;
use App\Models\Faq;
use App\Models\Order;
use App\Models\Page;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\PrintOrder;
use App\Models\Report;
use App\Models\Review;
use App\Models\SupportTicket;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\AuthorPayoutPolicy;
use App\Policies\AuthorPolicy;
use App\Policies\BannerPolicy;
use App\Policies\BookPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\CouponPolicy;
use App\Policies\DevicePolicy;
use App\Policies\FaqPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PagePolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PlatformSettingPolicy;
use App\Policies\PrintOrderPolicy;
use App\Policies\ReportPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\RolePolicy;
use App\Policies\SupportTicketPolicy;
use App\Policies\UserPolicy;
use App\Support\PhoneNormalizer;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as FilamentLoginResponse;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FilamentLoginResponse::class, PanelSafeLoginResponse::class);
    }

    public function boot(): void
    {
        // Behind TLS-terminating proxies (Cloudflare) generate https asset/route URLs.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(Book::class, BookPolicy::class);
        Gate::policy(Author::class, AuthorPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(AuthorPayout::class, AuthorPayoutPolicy::class);
        Gate::policy(PrintOrder::class, PrintOrderPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Device::class, DevicePolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Coupon::class, CouponPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Banner::class, BannerPolicy::class);
        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(SupportTicket::class, SupportTicketPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(PlatformSetting::class, PlatformSettingPolicy::class);
        Gate::policy(Faq::class, FaqPolicy::class);

        // Super Admin has full access, except invariants checked inside policies (e.g. buying own book, deleting sole super-admin).
        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->isSuperAdmin() || $user->isBlocked()) {
                return null;
            }

            if (in_array($ability, ['buy', 'delete', 'suspendOrBan'], true)) {
                return null;
            }

            return true;
        });

        // Platform-wide Gates strictly aligned with docs/03-roles-and-permissions.md
        Gate::define('settings.manage', fn (User $user): bool => $user->isSuperAdmin() && ! $user->isBlocked());
        Gate::define('pricing.manage', fn (User $user): bool => $user->isSuperAdmin() && ! $user->isBlocked());
        Gate::define('roles.manage', fn (User $user): bool => $user->isSuperAdmin() && ! $user->isBlocked());
        Gate::define('payouts.approve', fn (User $user): bool => $user->isSuperAdmin() && ! $user->isBlocked());
        Gate::define('finance.export', fn (User $user): bool => $user->isSuperAdmin() && ! $user->isBlocked());
        Gate::define('payments.verify-manual', fn (User $user): bool => ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin']));
        Gate::define('support.reply', fn (User $user): bool => ! $user->isBlocked() && $user->hasAnyRole(['admin', 'super-admin', 'support']));

        // Audit failed sign-in attempts & lockouts (SUPER-009).
        Event::listen(Failed::class, function (Failed $event): void {
            try {
                $identifier = (string) ($event->credentials['email']
                    ?? $event->credentials['phone']
                    ?? $event->user?->email
                    ?? 'unknown');

                AuditLog::query()->create([
                    'actor_id' => $event->user instanceof User ? $event->user->id : null,
                    'action' => 'auth.login_failed',
                    'subject_type' => $event->user instanceof User ? User::class : null,
                    'subject_id' => $event->user instanceof User ? $event->user->id : null,
                    'before' => null,
                    'after' => [
                        'identifier' => $identifier,
                        'guard' => $event->guard,
                        'reason' => $event->user instanceof User ? 'invalid_credentials' : 'account_not_found',
                        'path' => request()?->path(),
                    ],
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                ]);
            } catch (Throwable) {
                // Never break authentication flow if audit table is unavailable.
            }
        });

        Event::listen(Lockout::class, function (Lockout $event): void {
            try {
                $identifier = (string) ($event->request->input('email')
                    ?? $event->request->input('phone')
                    ?? 'unknown');

                AuditLog::query()->create([
                    'actor_id' => null,
                    'action' => 'auth.login_lockout',
                    'subject_type' => null,
                    'subject_id' => null,
                    'before' => null,
                    'after' => [
                        'identifier' => $identifier,
                        'reason' => 'rate_limited',
                        'path' => $event->request->path(),
                    ],
                    'ip_address' => $event->request->ip(),
                    'user_agent' => $event->request->userAgent(),
                ]);
            } catch (Throwable) {
                // Ignore if audit log write fails.
            }
        });

        // Rate limit ALL auth endpoints (per phone/email AND per IP).
        RateLimiter::for('auth', function (Request $request): array {
            $identifier = mb_strtolower(trim((string) ($request->input('phone') ?: $request->input('email') ?: 'anon')));

            return [
                Limit::perMinute(10)->by('auth-ip:'.$request->ip()),
                Limit::perMinute(5)->by('auth-id:'.$identifier),
            ];
        });

        RateLimiter::for('otp', function (Request $request): array {
            $rawPhone = (string) $request->input('phone', 'unknown');
            try {
                $phoneKey = PhoneNormalizer::normalize($rawPhone);
            } catch (Throwable) {
                $phoneKey = preg_replace('/\s+/', '', $rawPhone) ?: 'unknown';
            }

            return [
                Limit::perMinute(3)->by('otp-phone:'.$phoneKey),
                Limit::perMinute(10)->by('otp-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('otp-verify', function (Request $request): array {
            $rawPhone = (string) $request->input('phone', 'unknown');
            try {
                $phoneKey = PhoneNormalizer::normalize($rawPhone);
            } catch (Throwable) {
                $phoneKey = preg_replace('/\s+/', '', $rawPhone) ?: 'unknown';
            }

            return [
                Limit::perMinute(5)->by('otp-verify-phone:'.$phoneKey),
                Limit::perMinute(15)->by('otp-verify-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('email-otp', function (Request $request): array {
            $userKey = (string) ($request->user()?->id ?? 'anon');

            return [
                Limit::perMinute(3)->by('email-otp-user:'.$userKey),
                Limit::perMinute(10)->by('email-otp-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('email-otp-verify', function (Request $request): array {
            $userKey = (string) ($request->user()?->id ?? 'anon');

            return [
                Limit::perMinute(5)->by('email-otp-verify-user:'.$userKey),
                Limit::perMinute(15)->by('email-otp-verify-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('payments', function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('chapters', function (Request $request): array {
            $limits = [
                Limit::perMinute(60)->by('chapters-ip:'.$request->ip()),
            ];

            $user = $request->user('sanctum') ?? $request->user();
            if ($user !== null) {
                $limits[] = Limit::perMinute(45)->by('chapters-user:'.$user->id);
            }

            return $limits;
        });

        RateLimiter::for('downloads', function (Request $request): array {
            $limits = [
                Limit::perMinute(10)->by('downloads-ip:'.$request->ip()),
            ];

            $user = $request->user('sanctum') ?? $request->user();
            if ($user !== null) {
                $limits[] = Limit::perMinute(6)->by('downloads-user:'.$user->id);
            }

            return $limits;
        });

        RateLimiter::for('reader-session', function (Request $request): array {
            $limits = [
                Limit::perMinute(20)->by('reader-session-ip:'.$request->ip()),
            ];

            $user = $request->user('sanctum') ?? $request->user();
            if ($user !== null) {
                $limits[] = Limit::perMinute(20)->by('reader-session-user:'.$user->id);
            }

            return $limits;
        });
    }
}
