<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Bookmark;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bookmark>
 */
class BookmarkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'cfi' => 'epubcfi(/6/'.fake()->numberBetween(2, 20).'!/4/2/'.fake()->numberBetween(2, 30).':0)',
            'chapter' => 'অধ্যায় '.fake()->numberBetween(1, 10),
            'page' => fake()->numberBetween(5, 180),
            'label' => fake()->sentence(4),
        ];
    }
}
