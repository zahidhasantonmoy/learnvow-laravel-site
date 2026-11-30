<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'user_id' => User::factory(),
            'method' => 'manual',
            'provider' => fake()->randomElement(['bkash', 'nagad']),
            'sender_number' => '017'.fake()->numerify('########'),
            'trx_id' => 'TRX'.strtoupper(Str::random(10)),
            'amount_poisha' => 15000,
            'fee_poisha' => 300,
            'currency' => 'BDT',
            'status' => 'pending',
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    public function verified(?User $verifier = null): static
    {
        return $this->state(fn () => [
            'status' => 'verified',
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);
    }
}
