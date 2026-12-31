<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaCommentLog extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'channel',
        'post_id',
        'comment_id',
        'parent_comment_id',
        'sender_id',
        'sender_name',
        'message',
        'matched_book_id',
        'intent',
        'action_taken',
        'public_reply_text',
        'private_dm_sent',
        'is_hidden',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'private_dm_sent' => 'boolean',
            'is_hidden' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'matched_book_id');
    }
}
