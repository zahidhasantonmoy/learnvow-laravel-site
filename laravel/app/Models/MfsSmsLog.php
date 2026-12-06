<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfsSmsLog extends Model
{
    protected $table = 'mfs_sms_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'provider',
        'sender_address',
        'raw_body',
        'trx_id',
        'amount_poisha',
        'sender_number',
        'status',
        'matched_payment_id',
        'received_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_poisha' => 'integer',
            'received_at' => 'datetime',
        ];
    }

    public function matchedPayment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'matched_payment_id');
    }
}
