<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsOutbox extends Model
{
    protected $table = 'sms_outbox';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'phone',
        'message',
        'purpose',
        'status',
        'attempts',
        'sim_slot',
        'gateway_device',
        'expires_at',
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
            'attempts' => 'integer',
            'sim_slot' => 'integer',
            'expires_at' => 'datetime',
            'claimed_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}
