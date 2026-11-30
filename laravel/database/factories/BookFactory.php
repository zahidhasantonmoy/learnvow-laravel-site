<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(3);
        $title = rtrim($title, '.');

        return [
            'author_id' => Author::factory(),
            'category_id' => Category::factory(),
            'title' => $title,
            'title_en' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 99999),
            'subtitle' => fake()->optional()->sentence(5),
            'description' => fake()->paragraphs(2, true),
            'description_en' => fake()->paragraphs(2, true),
            'sample_excerpt' => fake()->paragraphs(2, true),
            'isbn' => null,
            'language' => 'bn',
            'rights_territories' => ['BD', 'GLOBAL'],
            'price_bdt' => fake()->randomElement([9900, 12000, 15000, 19900, 25000]),
            'is_free' => false,
            'is_public_domain' => false,
            'is_subscription_included' => true,
            'has_audiobook' => fake()->boolean(30),
            'sample_percent' => 10,
            'page_count' => fake()->numberBetween(120, 420),
            'published_year' => fake()->numberBetween(2018, 2026),
            'status' => 'published',
            'published_at' => now(),
            'bd_pod' => fake()->boolean(50),
            'intl_pod' => false,
            'print_pdf' => fake()->boolean(40),
            'rating_avg' => 0,
            'rating_count' => 0,
            'reads_count' => fake()->numberBetween(10, 500),
        ];
    }

    public function free(): static
    {
        return $this->state(fn () => [
            'price_bdt' => 0,
            'is_free' => true,
            'is_subscription_included' => false,
        ]);
    }

    public function publicDomain(): static
    {
        return $this->free()->state(fn () => [
            'is_public_domain' => true,
            'sample_percent' => 100,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => 'draft',
            'published_at' => null,
        ]);
    }
}
