<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReadingProgress>
 */
class ReadingProgressFactory extends Factory
{
    public function definition(): array
    {
        $totalPages = fake()->numberBetween(120, 320);
        $page = fake()->numberBetween(10, $totalPages);
        $percent = round(($page / $totalPages) * 100, 2);

        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'cfi' => 'epubcfi(/6/'.fake()->numberBetween(2, 20).'!/4/2/'.fake()->numberBetween(2, 40).':0)',
            'percent' => $percent,
            'chapter' => 'অধ্যায় '.fake()->numberBetween(1, 12),
            'page' => $page,
            'total_pages' => $totalPages,
            'reading_seconds' => fake()->numberBetween(300, 7200),
            'device_id' => 'web-default',
            'last_read_at' => now(),
        ];
    }
}
