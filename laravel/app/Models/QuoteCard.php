<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class QuoteCard extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'highlight_id',
        'book_id',
        'disk',
        'image_path',
        'status',
        'share_token',
        'generated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function highlight(): BelongsTo
    {
        return $this->belongsTo(Highlight::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path || $this->status !== 'ready') {
            return null;
        }

        return route('quotes.image', ['token' => $this->share_token]);
    }

    public function imageContents(): ?string
    {
        if (! $this->image_path || ! Storage::disk($this->disk ?: 'public')->exists($this->image_path)) {
            return null;
        }

        return (string) Storage::disk($this->disk ?: 'public')->get($this->image_path);
    }
}
