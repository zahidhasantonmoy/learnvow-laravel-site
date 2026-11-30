<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->text('gift_message')->nullable()->after('recipient_contact');
            $table->timestamp('refunded_at')->nullable()->after('paid_at');
            $table->text('refund_reason')->nullable()->after('refunded_at');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->text('verification_note')->nullable()->after('verified_at');
            $table->boolean('duplicate_trx_flagged')->default(false)->after('rejection_reason');
            $table->unsignedSmallInteger('duplicate_attempts_count')->default(0)->after('duplicate_trx_flagged');
            $table->boolean('amount_mismatch')->default(false)->after('duplicate_attempts_count');
        });

        Schema::create('gift_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->foreignId('sender_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_contact', 120);
            $table->text('message')->nullable();
            $table->string('status', 24)->default('active'); // active|redeemed|revoked
            $table->foreignId('redeemed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['recipient_contact', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_codes');

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn([
                'verification_note',
                'duplicate_trx_flagged',
                'duplicate_attempts_count',
                'amount_mismatch',
            ]);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'gift_message',
                'refunded_at',
                'refund_reason',
            ]);
        });
    }
};
