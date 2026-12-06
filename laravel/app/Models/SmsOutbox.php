<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsOutbox extends Model
{
    public const PRIORITY_OTP = 10;

    public const PRIORITY_INDIVIDUAL = 5;

    public const PRIORITY_BROADCAST = 1;

    protected $table = 'sms_outbox';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'phone',
        'message',
        'purpose',
        'priority',
        'campaign_id',
        'status',
        'attempts',
        'sim_slot',
        'gateway_device',
        'expires_at',
        'scheduled_at',
        'claimed_at',
        'sent_at',
        'error_message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'campaign_id' => 'integer',
            'attempts' => 'integer',
            'sim_slot' => 'integer',
            'expires_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'claimed_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(SmsCampaign::class, 'campaign_id');
    }
}
