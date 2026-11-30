<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Highlight;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Highlight>
 */
class HighlightFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'cfi_range' => 'epubcfi(/6/6!/4/2/12,/1:0,/1:48)',
            'selected_text' => fake()->sentence(10),
            'color' => fake()->randomElement(Highlight::COLORS),
            'note' => fake()->optional()->sentence(8),
            'chapter' => 'অধ্যায় '.fake()->numberBetween(1, 8),
        ];
    }
}
