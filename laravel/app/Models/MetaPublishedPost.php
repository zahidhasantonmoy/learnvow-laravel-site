<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaPublishedPost extends Model
{
    public const CHANNEL_FACEBOOK = 'facebook';

    public const CHANNEL_INSTAGRAM = 'instagram';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'book_id',
        'channel',
        'external_post_id',
        'caption',
        'post_url',
        'status',
        'published_at',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
