<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $gross = 15000;
        $fee = 300;
        $split = OrderItem::splitPoisha($gross, $fee, 80);

        return [
            'order_id' => Order::factory(),
            'book_id' => Book::factory(),
            'item_type' => 'ebook',
            'title_snapshot' => fake()->sentence(3),
            'quantity' => 1,
            'unit_price_poisha' => $gross,
            'gross_poisha' => $gross,
            'fee_poisha' => $fee,
            'net_poisha' => $split['net_poisha'],
            'author_share_pct' => 80,
            'author_share' => $split['author_share'],
            'platform_share' => $split['platform_share'],
        ];
    }
}
