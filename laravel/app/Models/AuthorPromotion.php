<?php

namespace App\Models;

use App\Support\CatalogCache;
use Database\Factories\AuthorPromotionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthorPromotion extends Model
{
    /** @use HasFactory<AuthorPromotionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'author_id',
        'book_id',
        'type',
        'discount_percent',
        'promo_price_poisha',
        'starts_at',
        'ends_at',
        'status',
        'notes',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            CatalogCache::flush();
        });
        static::deleted(static function (): void {
            CatalogCache::flush();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'promo_price_poisha' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function scopeCurrentlyRunning(Builder $query): Builder
    {
        $now = now();

        return $query
            ->whereIn('status', ['scheduled', 'active'])
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now);
    }

    public function isCurrentlyRunning(): bool
    {
        return in_array($this->status, ['scheduled', 'active'], true)
            && $this->starts_at !== null
            && $this->ends_at !== null
            && $this->starts_at->lessThanOrEqualTo(now())
            && $this->ends_at->greaterThanOrEqualTo(now());
    }

    public function effectivePricePoisha(int $basePricePoisha): int
    {
        if ($this->type === 'free_days') {
            return 0;
        }

        if ($this->promo_price_poisha !== null) {
            return max(0, min($basePricePoisha, (int) $this->promo_price_poisha));
        }

        if ($this->discount_percent !== null && $this->discount_percent > 0) {
            $discount = intdiv($basePricePoisha * (int) $this->discount_percent, 100);

            return max(0, $basePricePoisha - $discount);
        }

        return $basePricePoisha;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }
}
