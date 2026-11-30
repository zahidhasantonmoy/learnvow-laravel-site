<?php

namespace App\Models;

use Database\Factories\PrintEditionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintEdition extends Model
{
    /** @use HasFactory<PrintEditionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'book_id',
        'edition_type',
        'print_file_disk',
        'print_file_path',
        'trim_size',
        'paper_type',
        'binding',
        'page_count',
        'price_poisha',
        'is_active',
    ];

    /**
     * Raw print-ready file paths must never be exposed in API responses.
     *
     * @var list<string>
     */
    protected $hidden = [
        'print_file_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_count' => 'integer',
            'price_poisha' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function printOrders(): HasMany
    {
        return $this->hasMany(PrintOrder::class);
    }
}
