<?php

namespace App\Models;

use Database\Factories\GiftCodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GiftCode extends Model
{
    /** @use HasFactory<GiftCodeFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'order_id',
        'book_id',
        'sender_user_id',
        'recipient_user_id',
        'recipient_contact',
        'message',
        'status',
        'redeemed_by_user_id',
        'redeemed_at',
        'revoked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'redeemed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = 'LVGIFT-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by_user_id');
    }
}
