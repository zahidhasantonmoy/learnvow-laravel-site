<?php

namespace App\Models;

use Database\Factories\AuthorPayoutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuthorPayout extends Model
{
    /** @use HasFactory<AuthorPayoutFactory> */
    use HasFactory;

    public const MIN_PAYOUT_POISHA = 50000; // ৳500 minimum

    /**
     * @var list<string>
     */
    protected $fillable = [
        'author_id',
        'amount_poisha',
        'method',
        'destination_snapshot',
        'status',
        'period_month',
        'approved_by',
        'approved_at',
        'paid_at',
        'trx_reference',
        'notes',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'destination_snapshot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_poisha' => 'integer',
            'destination_snapshot' => 'encrypted',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(AuthorEarning::class);
    }
}
