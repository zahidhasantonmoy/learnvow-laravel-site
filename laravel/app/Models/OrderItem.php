<?php

namespace App\Models;

use App\Observers\OrderItemObserver;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy(OrderItemObserver::class)]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'book_id',
        'item_type',
        'title_snapshot',
        'quantity',
        'unit_price_poisha',
        'gross_poisha',
        'fee_poisha',
        'net_poisha',
        'author_share_pct',
        'author_share',
        'platform_share',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_poisha' => 'integer',
            'gross_poisha' => 'integer',
            'fee_poisha' => 'integer',
            'net_poisha' => 'integer',
            'author_share_pct' => 'integer',
            'author_share' => 'integer',
            'platform_share' => 'integer',
        ];
    }

    /**
     * Compute integer-poisha net, author_share, and platform_share without floats.
     *
     * @return array{net_poisha: int, author_share: int, platform_share: int}
     */
    public static function splitPoisha(int $grossPoisha, int $feePoisha = 0, int $sharePct = 80): array
    {
        $net = max(0, $grossPoisha - $feePoisha);
        $authorShare = intdiv($net * $sharePct, 100);
        $platformShare = $net - $authorShare;

        return [
            'net_poisha' => $net,
            'author_share' => $authorShare,
            'platform_share' => $platformShare,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function authorEarning(): HasOne
    {
        return $this->hasOne(AuthorEarning::class);
    }
}
