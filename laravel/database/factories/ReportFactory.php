<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'reporter_name' => fake()->name(),
            'reporter_email' => fake()->safeEmail(),
            'reportable_type' => Book::class,
            'reportable_id' => Book::factory(),
            'reason' => 'copyright',
            'details' => fake()->paragraph(),
            'evidence_url' => fake()->optional()->url(),
            'status' => 'open',
            'sla_due_at' => now()->addHours(Report::SLA_HOURS),
        ];
    }
}
