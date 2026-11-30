<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Author>
 */
class AuthorFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->name();

        return [
            'user_id' => User::factory(),
            'pen_name' => $name,
            'pen_name_en' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 99999),
            'bio' => fake()->paragraph(),
            'bio_en' => fake()->paragraph(),
            'type' => 'author',
            'status' => 'approved',
            'revenue_share_pct' => 80,
            'website_url' => fake()->optional()->url(),
            'social_links' => ['facebook' => 'https://facebook.com/'.Str::slug($name)],
            'nid_number' => fake()->numerify('##########'),
            'bkash_number' => '017'.fake()->numerify('########'),
            'bank_account_name' => $name,
            'bank_account_number' => fake()->numerify('#############'),
            'bank_name' => 'Dutch-Bangla Bank',
            'bank_branch' => 'Dhanmondi',
            'bank_routing_number' => fake()->numerify('#########'),
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }

    public function publisher(): static
    {
        return $this->state(fn () => [
            'type' => 'publisher',
        ]);
    }
}
