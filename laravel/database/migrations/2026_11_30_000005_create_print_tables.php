<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_editions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('edition_type', 24); // bd_pod|intl_pod|print_pdf
            $table->string('print_file_disk', 32)->default('r2');
            $table->string('print_file_path', 500)->nullable();
            $table->string('trim_size', 32)->nullable();
            $table->string('paper_type', 64)->nullable();
            $table->string('binding', 32)->default('paperback');
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->unsignedInteger('price_poisha');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['book_id', 'edition_type', 'is_active']);
        });

        Schema::create('print_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->foreignId('print_edition_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 24); // bd_pod|intl_pod|print_pdf
            $table->string('status', 32)->default('pending'); // pending|assigned|printing|shipped|delivered|cancelled
            $table->foreignId('assigned_partner_id')->nullable()->constrained('users')->nullOnDelete();

            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('unit_price_poisha');
            $table->unsignedInteger('shipping_poisha')->default(0);
            $table->unsignedInteger('total_poisha');
            $table->unsignedInteger('partner_cost_poisha')->default(0);
            $table->unsignedInteger('author_share_poisha')->default(0);

            $table->string('shipping_name', 120)->nullable();
            $table->string('shipping_phone', 32)->nullable();
            $table->text('shipping_address')->nullable();
            $table->string('shipping_city', 80)->nullable();
            $table->string('shipping_country', 2)->default('BD');
            $table->string('tracking_number', 100)->nullable();
            $table->string('courier', 64)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['assigned_partner_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('pdf_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('print_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('watermarked_disk', 32)->default('r2');
            $table->string('watermarked_path', 500)->nullable();
            $table->string('watermark_token', 64)->unique();
            $table->unsignedSmallInteger('download_count')->default(0);
            $table->unsignedSmallInteger('max_downloads')->default(5);
            $table->timestamp('last_downloaded_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revoked_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdf_downloads');
        Schema::dropIfExists('print_orders');
        Schema::dropIfExists('print_editions');
    }
};
