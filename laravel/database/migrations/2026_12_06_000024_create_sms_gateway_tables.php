<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_outbox', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 32)->index();
            $table->text('message');
            $table->string('purpose', 32)->default('auth');
            $table->string('status', 24)->default('pending')->index(); // pending|processing|sent|failed|expired
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('sim_slot')->nullable();
            $table->string('gateway_device', 120)->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('mfs_sms_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 24)->index(); // bkash|nagad
            $table->string('sender_address', 64);
            $table->text('raw_body');
            $table->string('trx_id', 100)->unique();
            $table->unsignedBigInteger('amount_poisha');
            $table->string('sender_number', 32)->nullable();
            $table->string('status', 24)->default('unmatched')->index(); // matched|unmatched|mismatch|duplicate
            $table->foreignId('matched_payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mfs_sms_logs');
        Schema::dropIfExists('sms_outbox');
    }
};
