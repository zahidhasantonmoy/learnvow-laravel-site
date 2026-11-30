<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\User;
use App\Models\UserBook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserBook>
 */
class UserBookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'source' => 'owned',
            'order_id' => null,
            'subscription_id' => null,
            'granted_by_user_id' => null,
            'granted_at' => now(),
            'expires_at' => null,
            'revoked_at' => null,
        ];
    }
}
