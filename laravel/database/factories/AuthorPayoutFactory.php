<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\AuthorPayout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuthorPayout>
 */
class AuthorPayoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'author_id' => Author::factory(),
            'amount_poisha' => 75000, // ৳750 (>= ৳500 minimum)
            'method' => 'bkash',
            'destination_snapshot' => '017'.fake()->numerify('########'),
            'status' => 'requested',
            'period_month' => now()->format('Y-m'),
            'approved_by' => null,
            'approved_at' => null,
            'paid_at' => null,
            'trx_reference' => null,
        ];
    }
}
