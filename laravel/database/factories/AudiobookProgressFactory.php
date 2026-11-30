<?php

namespace Database\Factories;

use App\Models\AudiobookProgress;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AudiobookProgress>
 */
class AudiobookProgressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'chapter_id' => null,
            'position_seconds' => 120,
            'duration_seconds' => 900,
            'playback_rate' => 1.00,
            'listened_seconds' => 360,
            'device_id' => 'audio-dev-1',
            'last_listened_at' => now(),
        ];
    }
}
