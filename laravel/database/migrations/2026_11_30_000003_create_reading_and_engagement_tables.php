<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('source', 24); // owned|subscription|gift|free
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('granted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('granted_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'book_id', 'source'], 'user_books_user_book_source_unique');
            $table->index(['user_id', 'book_id']);
            $table->index(['user_id', 'expires_at']);
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 128);
            $table->string('device_name', 120)->nullable();
            $table->string('platform', 24)->default('web'); // web|android|ios
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_id']);
            $table->index(['user_id', 'revoked_at']);
        });

        Schema::create('reading_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('cfi', 500)->nullable();
            $table->decimal('percent', 5, 2)->default(0);
            $table->string('chapter', 191)->nullable();
            $table->unsignedInteger('page')->nullable();
            $table->unsignedInteger('total_pages')->nullable();
            $table->unsignedInteger('reading_seconds')->default(0);
            $table->string('device_id', 128)->nullable();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'book_id'], 'reading_progress_user_book_unique');
        });

        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('cfi', 500);
            $table->string('chapter', 191)->nullable();
            $table->unsignedInteger('page')->nullable();
            $table->string('label', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'book_id']);
        });

        Schema::create('highlights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('cfi_range', 500);
            $table->text('selected_text');
            $table->string('color', 16)->default('yellow'); // yellow|green|blue|pink
            $table->text('note')->nullable();
            $table->string('chapter', 191)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'book_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->string('title', 191)->nullable();
            $table->text('body')->nullable();
            $table->string('status', 24)->default('published'); // pending|published|hidden|removed
            $table->text('author_reply')->nullable();
            $table->timestamp('author_replied_at')->nullable();
            $table->boolean('is_verified_purchase')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'book_id']);
            $table->index(['book_id', 'status']);
        });

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'book_id']);
        });

        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 191)->unique();
            $table->text('description')->nullable();
            $table->string('type', 24)->default('shelf'); // shelf|series|curated
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'type']);
        });

        Schema::create('collection_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['collection_id', 'book_id']);
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->boolean('notify_new_books')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'author_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follows');
        Schema::dropIfExists('collection_books');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('highlights');
        Schema::dropIfExists('bookmarks');
        Schema::dropIfExists('reading_progress');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('user_books');
    }
};
