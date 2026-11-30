<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('group', 48)->default('general');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('requester_name', 120);
            $table->string('requester_email', 191)->nullable();
            $table->string('subject', 255);
            $table->string('status', 24)->default('open'); // open|replied|resolved|closed
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_replied_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('support_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_role', 32)->default('reader');
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('coupons', function (Blueprint $table): void {
            $table->foreignId('book_id')->nullable()->after('code')->constrained()->nullOnDelete();
            $table->index('book_id');
        });

        Schema::table('print_orders', function (Blueprint $table): void {
            $table->text('tracking_notes')->nullable()->after('courier');
        });
    }

    public function down(): void
    {
        Schema::table('print_orders', function (Blueprint $table): void {
            $table->dropColumn('tracking_notes');
        });

        Schema::table('coupons', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('book_id');
        });

        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('platform_settings');
    }
};
