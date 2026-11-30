<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Order;
use App\Models\PrintOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrintOrder>
 */
class PrintOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->state(['type' => 'print']),
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'print_edition_id' => null,
            'type' => 'bd_pod',
            'status' => 'pending',
            'assigned_partner_id' => null,
            'quantity' => 1,
            'unit_price_poisha' => 35000,
            'shipping_poisha' => 6000,
            'total_poisha' => 41000,
            'partner_cost_poisha' => 18000,
            'author_share_poisha' => 13600,
            'shipping_name' => fake()->name(),
            'shipping_phone' => '+88017'.fake()->numerify('########'),
            'shipping_address' => 'House 12, Road 5, Dhanmondi',
            'shipping_city' => 'Dhaka',
            'shipping_country' => 'BD',
        ];
    }
}
