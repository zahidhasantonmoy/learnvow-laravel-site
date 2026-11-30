<?php

namespace App\Models;

use Database\Factories\BookFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookFile extends Model
{
    /** @use HasFactory<BookFileFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'book_id',
        'type',
        'disk',
        'storage_path',
        'original_filename',
        'mime_type',
        'size_bytes',
        'checksum_sha256',
        'chapter_count',
        'duration_seconds',
        'toc_json',
        'is_fixed_layout',
        'is_active',
    ];

    /**
     * Raw storage paths MUST NEVER appear in serialized responses.
     *
     * @var list<string>
     */
    protected $hidden = [
        'storage_path',
        'original_filename',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'chapter_count' => 'integer',
            'duration_seconds' => 'integer',
            'toc_json' => 'array',
            'is_fixed_layout' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
