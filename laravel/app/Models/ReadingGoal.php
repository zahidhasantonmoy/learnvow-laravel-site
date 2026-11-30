<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingGoal extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'daily_minutes_target',
        'weekly_books_target',
        'yearly_books_target',
        'current_streak_days',
        'longest_streak_days',
        'last_read_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'daily_minutes_target' => 'integer',
            'weekly_books_target' => 'integer',
            'yearly_books_target' => 'integer',
            'current_streak_days' => 'integer',
            'longest_streak_days' => 'integer',
            'last_read_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
