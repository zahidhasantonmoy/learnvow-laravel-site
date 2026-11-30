<?php

namespace App\Models;

use Database\Factories\HighlightFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Highlight extends Model
{
    /** @use HasFactory<HighlightFactory> */
    use HasFactory;

    public const COLORS = ['yellow', 'green', 'blue', 'pink'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'cfi_range',
        'selected_text',
        'color',
        'note',
        'chapter',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function quoteCard(): HasOne
    {
        return $this->hasOne(QuoteCard::class);
    }
}
