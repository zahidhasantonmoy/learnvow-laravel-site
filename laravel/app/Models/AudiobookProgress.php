<?php

namespace App\Models;

use Database\Factories\AudiobookProgressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AudiobookProgress extends Model
{
    /** @use HasFactory<AudiobookProgressFactory> */
    use HasFactory;

    protected $table = 'audiobook_progress';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'chapter_id',
        'position_seconds',
        'duration_seconds',
        'playback_rate',
        'listened_seconds',
        'device_id',
        'last_listened_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position_seconds' => 'integer',
            'duration_seconds' => 'integer',
            'playback_rate' => 'decimal:2',
            'listened_seconds' => 'integer',
            'last_listened_at' => 'datetime',
        ];
    }

    /**
     * Idempotent upsert keyed on (user_id, book_id), mirroring ReadingProgress.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function upsertForUserBook(int $userId, int $bookId, array $attributes): self
    {
        return static::query()->updateOrCreate(
            ['user_id' => $userId, 'book_id' => $bookId],
            array_merge($attributes, ['last_listened_at' => $attributes['last_listened_at'] ?? now()])
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(BookChapter::class, 'chapter_id');
    }
}
