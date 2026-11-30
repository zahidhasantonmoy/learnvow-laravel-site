<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionEvent>
 */
class SubscriptionEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'user_id' => User::factory(),
            'event_type' => 'activated',
            'payload' => ['source' => 'manual_trx_verified'],
            'occurred_at' => now(),
        ];
    }
}
