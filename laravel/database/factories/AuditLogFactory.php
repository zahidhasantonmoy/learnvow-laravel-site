<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'action' => 'payment.verified',
            'subject_type' => null,
            'subject_id' => null,
            'before' => ['status' => 'pending'],
            'after' => ['status' => 'verified'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'LearnVow/1.0',
            'created_at' => now(),
        ];
    }
}
