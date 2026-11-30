<?php

namespace App\Models;

use Database\Factories\BookChapterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookChapter extends Model
{
    /** @use HasFactory<BookChapterFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'book_id',
        'chapter_number',
        'title',
        'title_en',
        'slug',
        'content_disk',
        'content_path',
        'content_html',
        'word_count',
        'estimated_minutes',
        'size_bytes',
        'is_sample',
    ];

    /**
     * Private storage path MUST NEVER appear in any serialized response.
     *
     * @var list<string>
     */
    protected $hidden = [
        'content_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chapter_number' => 'integer',
            'word_count' => 'integer',
            'estimated_minutes' => 'integer',
            'size_bytes' => 'integer',
            'is_sample' => 'boolean',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
