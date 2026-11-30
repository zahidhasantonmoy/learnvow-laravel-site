<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('author_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount_poisha'); // minimum ৳500 = 50000 poisha
            $table->string('method', 24)->default('bkash'); // bkash|bank
            $table->text('destination_snapshot')->nullable(); // encrypted cast
            $table->string('status', 24)->default('requested'); // requested|approved|paid|rejected
            $table->string('period_month', 7)->nullable(); // YYYY-MM
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('trx_reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['author_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('author_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_payout_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 32); // sale|subscription_read
            $table->string('period_month', 7)->nullable(); // YYYY-MM
            $table->unsignedInteger('gross_poisha');
            $table->unsignedInteger('fee_poisha')->default(0);
            $table->unsignedTinyInteger('share_pct')->default(80);
            $table->unsignedInteger('net_poisha');
            $table->unsignedInteger('reading_share_bps')->nullable();
            $table->string('status', 24)->default('pending'); // pending|available|paid|reversed
            $table->timestamps();

            $table->index(['author_id', 'status']);
            $table->index(['author_id', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('author_earnings');
        Schema::dropIfExists('author_payouts');
    }
};
