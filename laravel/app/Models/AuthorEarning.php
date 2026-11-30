<?php

namespace App\Models;

use Database\Factories\AuthorEarningFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthorEarning extends Model
{
    /** @use HasFactory<AuthorEarningFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'author_id',
        'book_id',
        'order_item_id',
        'author_payout_id',
        'source',
        'period_month',
        'gross_poisha',
        'fee_poisha',
        'share_pct',
        'net_poisha',
        'reading_share_bps',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gross_poisha' => 'integer',
            'fee_poisha' => 'integer',
            'share_pct' => 'integer',
            'net_poisha' => 'integer',
            'reading_share_bps' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(AuthorPayout::class, 'author_payout_id');
    }
}
