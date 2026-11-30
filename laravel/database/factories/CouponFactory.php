<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(Str::random(8)),
            'description' => 'Seasonal reader discount',
            'type' => 'percent',
            'value' => 15,
            'min_order_poisha' => 10000,
            'max_discount_poisha' => 5000,
            'usage_limit' => 500,
            'per_user_limit' => 1,
            'used_count' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonths(2),
            'is_active' => true,
        ];
    }
}
