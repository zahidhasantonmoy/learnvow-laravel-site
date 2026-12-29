<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use SensitiveParameter;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    public const ACCOUNT_STATUSES = [
        'active',
        'trial',
        'expired',
        'suspended',
        'banned',
        'pending-approval',
    ];

    public const BLOCKED_STATUSES = [
        'suspended',
        'banned',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'phone',
        'password',
        'locale',
        'country',
        'notification_preferences',
        'plan',
        'status',
        'referral_code',
        'referred_by_user_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email_verification_code_hash',
        'app_authentication_secret',
        'app_authentication_recovery_codes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'notification_preferences' => 'array',
            'email_verification_expires_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return (string) ($this->email ?: $this->phone ?: $this->name);
    }

    /**
     * @return ?array<string>
     */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /**
     * @param  ?array<string>  $codes
     */
    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(['super-admin', 'admin', 'support']),
            'print-partner' => $this->hasRole('print-partner'),
            default => false,
        };
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }

    public function isBlocked(): bool
    {
        return in_array($this->status, self::BLOCKED_STATUSES, true);
    }

    public function canUsePremium(): bool
    {
        if ($this->isBlocked()) {
            return false;
        }

        $subscription = $this->activeSubscription()->first();

        return $subscription !== null && $subscription->isCurrentlyActive();
    }

    public function premiumEndsAt(): ?\Illuminate\Support\Carbon
    {
        if ($this->isBlocked()) {
            return null;
        }

        $subscription = $this->activeSubscription()->first();

        if ($subscription === null || ! $subscription->isCurrentlyActive()) {
            return null;
        }

        if ($subscription->status === 'grace') {
            return $subscription->grace_ends_at ?? $subscription->ends_at;
        }

        return $subscription->ends_at ?? $subscription->trial_ends_at;
    }

    public function isApprovedAuthor(): bool
    {
        return ! $this->isBlocked()
            && $this->hasRole('author')
            && $this->author?->status === 'approved';
    }

    public function author(): HasOne
    {
        return $this->hasOne(Author::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->whereIn('status', ['trial', 'active', 'grace', 'cancelled'])
            ->latestOfMany('ends_at');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function walletBalancePoisha(): int
    {
        return (int) $this->walletTransactions()->sum('amount_poisha');
    }

    public function userBooks(): HasMany
    {
        return $this->hasMany(UserBook::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function activeDevices(): HasMany
    {
        return $this->hasMany(Device::class)->whereNull('revoked_at');
    }

    public function readingProgress(): HasMany
    {
        return $this->hasMany(ReadingProgress::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function highlights(): HasMany
    {
        return $this->hasMany(Highlight::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function collections(): HasMany
    {
        return $this->hasMany(Collection::class);
    }

    public function follows(): HasMany
    {
        return $this->hasMany(Follow::class);
    }

    public function printOrders(): HasMany
    {
        return $this->hasMany(PrintOrder::class);
    }

    public function assignedPrintOrders(): HasMany
    {
        return $this->hasMany(PrintOrder::class, 'assigned_partner_id');
    }

    public function pdfDownloads(): HasMany
    {
        return $this->hasMany(PdfDownload::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function readingGoal(): HasOne
    {
        return $this->hasOne(ReadingGoal::class);
    }

    public function readingActivityLogs(): HasMany
    {
        return $this->hasMany(ReadingActivityLog::class);
    }

    public function vocabularyEntries(): HasMany
    {
        return $this->hasMany(VocabularyEntry::class);
    }

    public function referralsMade(): HasMany
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    public function referralReceived(): HasOne
    {
        return $this->hasOne(Referral::class, 'referee_id');
    }

    public function quoteCards(): HasMany
    {
        return $this->hasMany(QuoteCard::class);
    }

    public function readingCircles(): HasMany
    {
        return $this->hasMany(ReadingCircle::class, 'owner_id');
    }

    public function ensureReferralCode(): string
    {
        if (is_string($this->referral_code) && trim($this->referral_code) !== '') {
            return $this->referral_code;
        }

        do {
            $code = 'LVREF-'.strtoupper(Str::random(6));
        } while (static::query()->where('referral_code', $code)->exists());

        $this->forceFill(['referral_code' => $code])->save();

        return $code;
    }
}
