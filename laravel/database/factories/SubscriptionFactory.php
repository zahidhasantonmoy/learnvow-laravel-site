<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subscription_plan_id' => SubscriptionPlan::factory(),
            'status' => 'active',
            'auto_renew_from_wallet' => false,
            'trial_ends_at' => now()->subDay(),
            'starts_at' => now()->subDays(8),
            'ends_at' => now()->addDays(22),
            'grace_ends_at' => null,
            'cancelled_at' => null,
        ];
    }
}
