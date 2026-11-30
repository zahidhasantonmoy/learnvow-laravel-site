<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('description', 255)->nullable();
            $table->string('type', 24)->default('percent'); // percent|fixed_poisha
            $table->unsignedInteger('value');
            $table->unsignedInteger('min_order_poisha')->default(0);
            $table->unsignedInteger('max_discount_poisha')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedSmallInteger('per_user_limit')->default(1);
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'expires_at']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 24)->default('book'); // book|subscription|gift|print|wallet_topup
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_contact', 120)->nullable();
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedInteger('subtotal_poisha')->default(0);
            $table->unsignedInteger('discount_poisha')->default(0);
            $table->unsignedInteger('fee_poisha')->default(0);
            $table->unsignedInteger('total_poisha')->default(0);
            $table->string('currency', 3)->default('BDT');

            $table->string('status', 32)->default('pending'); // pending|payment_submitted|paid|cancelled|refunded
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('item_type', 24)->default('ebook'); // ebook|audiobook|subscription|print_copy|print_pdf
            $table->string('title_snapshot', 255);
            $table->unsignedSmallInteger('quantity')->default(1);

            // All monetary values stored in integer poisha
            $table->unsignedInteger('unit_price_poisha');
            $table->unsignedInteger('gross_poisha');
            $table->unsignedInteger('fee_poisha')->default(0);
            $table->unsignedInteger('net_poisha');
            $table->unsignedTinyInteger('author_share_pct')->default(80);
            $table->unsignedInteger('author_share');
            $table->unsignedInteger('platform_share');
            $table->timestamps();

            $table->index(['order_id', 'book_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('method', 32)->default('manual'); // manual|wallet|sslcommerz
            $table->string('provider', 32)->nullable(); // bkash|nagad|rocket|wallet|sslcommerz
            $table->string('sender_number', 32)->nullable();
            $table->string('trx_id', 100)->nullable()->unique();
            $table->unsignedInteger('amount_poisha');
            $table->unsignedInteger('fee_poisha')->default(0);
            $table->string('currency', 3)->default('BDT');
            $table->string('status', 32)->default('pending'); // pending|verified|rejected|refunded
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('status', 'payments_status_idx');
            $table->index(['user_id', 'status']);
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 120);
            $table->string('name_bn', 120)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('price_poisha'); // 9900 = ৳99/month
            $table->string('currency', 3)->default('BDT');
            $table->string('billing_interval', 24)->default('month');
            $table->unsignedTinyInteger('billing_interval_count')->default(1);
            $table->unsignedSmallInteger('trial_days')->default(7);
            $table->unsignedSmallInteger('grace_days')->default(3);
            $table->boolean('is_active')->default(true);
            $table->json('features')->nullable();
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 32)->default('trial'); // pending|trial|active|grace|expired|cancelled
            $table->boolean('auto_renew_from_wallet')->default(false);
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('latest_payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'ends_at']);
        });

        Schema::create('subscription_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 48);
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['subscription_id', 'occurred_at']);
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32); // credit_topup|credit_refund|credit_referral|debit_purchase|debit_subscription_renew|adjustment
            $table->integer('amount_poisha'); // signed integer poisha: +credit / -debit
            $table->bigInteger('balance_after_poisha')->default(0);
            $table->string('reference', 120)->nullable();
            $table->string('reference_type', 64)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('subscription_events');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('coupons');
    }
};
