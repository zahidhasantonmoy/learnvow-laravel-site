<?php

namespace App\Models;

use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'subscription_plan_id',
        'status',
        'auto_renew_from_wallet',
        'trial_ends_at',
        'starts_at',
        'ends_at',
        'grace_ends_at',
        'cancelled_at',
        'latest_payment_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'auto_renew_from_wallet' => 'boolean',
            'trial_ends_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCurrentlyActive(): bool
    {
        if (in_array($this->status, ['trial', 'active'], true)) {
            return $this->ends_at === null || $this->ends_at->isFuture();
        }

        if ($this->status === 'grace') {
            return $this->grace_ends_at !== null && $this->grace_ends_at->isFuture();
        }

        // Cancelled subscriptions retain full Premium access until ends_at.
        if ($this->status === 'cancelled') {
            return $this->ends_at !== null && $this->ends_at->isFuture();
        }

        return false;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function latestPayment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'latest_payment_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SubscriptionEvent::class);
    }

    public function userBooks(): HasMany
    {
        return $this->hasMany(UserBook::class);
    }
}
