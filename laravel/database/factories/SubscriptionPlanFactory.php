<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => 'premium-'.Str::lower(Str::random(6)),
            'name' => 'LearnVow Premium',
            'name_bn' => 'লার্নভাউ প্রিমিয়াম',
            'description' => 'Unlimited access to paid ebooks and audiobooks, ad-free.',
            'price_poisha' => 9900,
            'currency' => 'BDT',
            'billing_interval' => 'month',
            'billing_interval_count' => 1,
            'trial_days' => 7,
            'grace_days' => 3,
            'is_active' => true,
            'features' => ['all_paid_ebooks', 'all_audiobooks', 'ad_free', 'sync_3_devices'],
        ];
    }
}
