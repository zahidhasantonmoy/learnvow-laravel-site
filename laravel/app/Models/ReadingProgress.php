<?php

namespace App\Models;

use Database\Factories\ReadingProgressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingProgress extends Model
{
    /** @use HasFactory<ReadingProgressFactory> */
    use HasFactory;

    protected $table = 'reading_progress';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'cfi',
        'percent',
        'chapter',
        'page',
        'total_pages',
        'reading_seconds',
        'device_id',
        'last_read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'percent' => 'decimal:2',
            'page' => 'integer',
            'total_pages' => 'integer',
            'reading_seconds' => 'integer',
            'last_read_at' => 'datetime',
        ];
    }

    /**
     * Idempotent upsert keyed on (user_id, book_id).
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function upsertForUserBook(int $userId, int $bookId, array $attributes): self
    {
        return static::query()->updateOrCreate(
            ['user_id' => $userId, 'book_id' => $bookId],
            array_merge($attributes, ['last_read_at' => $attributes['last_read_at'] ?? now()])
        );
    }

    /**
     * Qualifying read for the subscription author pool: >= 10 minutes OR >= 10% of the book.
     */
    public function qualifiesForSubscriptionPool(): bool
    {
        return $this->reading_seconds >= 600 || (float) $this->percent >= 10.0;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
