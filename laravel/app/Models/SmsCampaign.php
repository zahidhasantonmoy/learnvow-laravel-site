<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmsCampaign extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENDING = 'sending';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'type',
        'channel',
        'audience_segment',
        'email_subject',
        'message_template',
        'email_body',
        'status',
        'total_sms_recipients',
        'total_email_recipients',
        'email_sent_count',
        'email_failed_count',
        'estimated_segments_per_sms',
        'scheduled_at',
        'respect_quiet_hours',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_sms_recipients' => 'integer',
            'total_email_recipients' => 'integer',
            'email_sent_count' => 'integer',
            'email_failed_count' => 'integer',
            'estimated_segments_per_sms' => 'integer',
            'scheduled_at' => 'datetime',
            'respect_quiet_hours' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SmsOutbox::class, 'campaign_id');
    }
}
