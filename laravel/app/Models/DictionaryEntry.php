<?php

namespace App\Models;

use Database\Factories\DictionaryEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DictionaryEntry extends Model
{
    /** @use HasFactory<DictionaryEntryFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'word',
        'normalized_word',
        'pronunciation',
        'part_of_speech',
        'meaning_bn',
        'meaning_en',
        'example_bn',
    ];

    public static function normalizeWord(string $word): string
    {
        $trimmed = trim($word);
        $stripped = preg_replace('/[^\p{L}\p{M}\p{N}\-]/u', '', $trimmed) ?? $trimmed;

        return mb_strtolower($stripped);
    }
}
