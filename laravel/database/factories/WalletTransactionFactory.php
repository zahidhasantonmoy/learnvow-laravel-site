<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'credit_topup',
            'amount_poisha' => 50000,
            'balance_after_poisha' => 50000,
            'reference' => 'WAL-'.strtoupper(Str::random(8)),
            'description' => 'Account balance credit',
        ];
    }
}
