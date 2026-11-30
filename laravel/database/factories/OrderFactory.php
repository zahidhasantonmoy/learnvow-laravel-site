<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = 15000;

        return [
            'order_number' => 'LV-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => User::factory(),
            'type' => 'book',
            'recipient_user_id' => null,
            'recipient_contact' => null,
            'coupon_id' => null,
            'subtotal_poisha' => $subtotal,
            'discount_poisha' => 0,
            'fee_poisha' => 300,
            'total_poisha' => $subtotal,
            'currency' => 'BDT',
            'status' => 'pending',
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }
}
