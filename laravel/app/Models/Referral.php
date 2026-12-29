<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'referrer_id',
        'referee_id',
        'referral_code',
        'reward_days',
        'referee_phone',
        'device_id',
        'status',
        'rejection_reason',
        'rewarded_at',
    ];

    /**
     * Never expose referee phone numbers or device fingerprints in JSON responses.
     *
     * @var list<string>
     */
    protected $hidden = [
        'referee_phone',
        'device_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reward_days' => 'integer',
            'rewarded_at' => 'datetime',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referee_id');
    }
}
