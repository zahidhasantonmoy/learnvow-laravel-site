<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(3);
        $title = rtrim($title, '.');

        return [
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(10, 9999),
            'title' => $title,
            'title_bn' => $title,
            'body' => fake()->paragraphs(3, true),
            'body_bn' => fake()->paragraphs(3, true),
            'meta_description' => fake()->sentence(12),
            'meta_description_bn' => fake()->sentence(12),
            'page_type' => 'static',
            'is_published' => true,
            'published_at' => now(),
        ];
    }
}
