<?php

namespace App\Models;

use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'user_id',
        'method',
        'provider',
        'sender_number',
        'trx_id',
        'amount_poisha',
        'fee_poisha',
        'currency',
        'status',
        'verified_by',
        'verified_at',
        'verification_note',
        'rejection_reason',
        'duplicate_trx_flagged',
        'duplicate_attempts_count',
        'amount_mismatch',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_poisha' => 'integer',
            'fee_poisha' => 'integer',
            'verified_at' => 'datetime',
            'duplicate_trx_flagged' => 'boolean',
            'duplicate_attempts_count' => 'integer',
            'amount_mismatch' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function isPendingVerification(): bool
    {
        return in_array($this->status, ['submitted', 'pending'], true);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
