<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\AuthorPromotion;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuthorPromotion>
 */
class AuthorPromotionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'author_id' => Author::factory(),
            'book_id' => Book::factory(),
            'type' => 'discount',
            'discount_percent' => 25,
            'promo_price_poisha' => null,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(3),
            'status' => 'active',
            'notes' => 'Launch promotional discount window',
        ];
    }
}
