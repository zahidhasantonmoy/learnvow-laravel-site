<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuthorEarning>
 */
class AuthorEarningFactory extends Factory
{
    public function definition(): array
    {
        $gross = 15000;
        $fee = 300;
        $sharePct = 80;
        $net = intdiv(($gross - $fee) * $sharePct, 100);

        return [
            'author_id' => Author::factory(),
            'book_id' => Book::factory(),
            'order_item_id' => null,
            'author_payout_id' => null,
            'source' => 'sale',
            'period_month' => now()->format('Y-m'),
            'gross_poisha' => $gross,
            'fee_poisha' => $fee,
            'share_pct' => $sharePct,
            'net_poisha' => $net,
            'reading_share_bps' => null,
            'status' => 'available',
        ];
    }
}
