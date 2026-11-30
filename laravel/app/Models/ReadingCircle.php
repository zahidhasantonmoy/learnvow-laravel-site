<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ReadingCircle extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'owner_id',
        'book_id',
        'name',
        'slug',
        'description',
        'is_public',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ReadingCircleMember::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(ReadingCirclePost::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }
}
