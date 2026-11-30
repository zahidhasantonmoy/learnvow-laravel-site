<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\GiftCode;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GiftCode>
 */
class GiftCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => GiftCode::generateUniqueCode(),
            'order_id' => Order::factory(),
            'book_id' => Book::factory(),
            'sender_user_id' => User::factory(),
            'recipient_user_id' => null,
            'recipient_contact' => '+88017'.fake()->numerify('########'),
            'message' => 'শুভ জন্মদিন! বইটি তোমার জন্য।',
            'status' => 'active',
        ];
    }
}
