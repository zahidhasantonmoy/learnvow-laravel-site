<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->string('book_type', 24)->default('ebook')->after('has_audiobook'); // ebook|audiobook|both
            $table->boolean('is_preorder')->default(false)->after('published_at');
            $table->timestamp('release_at')->nullable()->after('is_preorder');

            $table->index(['status', 'book_type']);
            $table->index(['is_preorder', 'release_at']);
        });

        Schema::table('book_chapters', function (Blueprint $table): void {
            $table->string('audio_disk', 32)->nullable()->after('content_path');
            $table->string('audio_path', 500)->nullable()->after('audio_disk'); // $hidden on model
            $table->unsignedInteger('audio_duration_seconds')->nullable()->after('audio_path');
        });

        Schema::create('audiobook_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('book_chapters')->nullOnDelete();
            $table->unsignedInteger('position_seconds')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->decimal('playback_rate', 3, 2)->default(1.00);
            $table->unsignedInteger('listened_seconds')->default(0);
            $table->string('device_id', 128)->nullable();
            $table->timestamp('last_listened_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'book_id'], 'audiobook_progress_user_book_unique');
        });

        Schema::create('author_promotions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24); // free_days|discount
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->unsignedInteger('promo_price_poisha')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 24)->default('scheduled'); // scheduled|active|ended|cancelled
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['book_id', 'status', 'starts_at', 'ends_at'], 'author_promos_active_idx');
            $table->index(['author_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('author_promotions');
        Schema::dropIfExists('audiobook_progress');

        Schema::table('book_chapters', function (Blueprint $table): void {
            $table->dropColumn(['audio_disk', 'audio_path', 'audio_duration_seconds']);
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex(['status', 'book_type']);
            $table->dropIndex(['is_preorder', 'release_at']);
            $table->dropColumn(['book_type', 'is_preorder', 'release_at']);
        });
    }
};
