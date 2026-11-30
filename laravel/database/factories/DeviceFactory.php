<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'device_id' => 'dev-'.Str::uuid()->toString(),
            'device_name' => fake()->randomElement(['Chrome on Android', 'Redmi Note 13', 'Firefox on Windows']),
            'platform' => fake()->randomElement(['web', 'android', 'ios']),
            'user_agent' => fake()->userAgent(),
            'last_seen_at' => now(),
            'revoked_at' => null,
        ];
    }
}
