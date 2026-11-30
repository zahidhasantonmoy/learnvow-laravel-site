<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VocabularyEntry extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'dictionary_entry_id',
        'book_id',
        'word',
        'meaning_bn',
        'meaning_en',
        'pronunciation',
        'context_sentence',
        'mastery_level',
        'review_count',
        'correct_count',
        'last_reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mastery_level' => 'integer',
            'review_count' => 'integer',
            'correct_count' => 'integer',
            'last_reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dictionaryEntry(): BelongsTo
    {
        return $this->belongsTo(DictionaryEntry::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
