<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->string('series_name', 191)->nullable()->after('subtitle');
            $table->string('series_slug', 191)->nullable()->after('series_name');
            $table->unsignedSmallInteger('series_order')->nullable()->after('series_slug');

            $table->index(['series_slug', 'series_order']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('referral_code', 24)->nullable()->unique()->after('status');
            $table->foreignId('referred_by_user_id')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
        });

        Schema::create('reading_goals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('daily_minutes_target')->default(20);
            $table->unsignedSmallInteger('weekly_books_target')->default(1);
            $table->unsignedSmallInteger('yearly_books_target')->default(12);
            $table->unsignedInteger('current_streak_days')->default(0);
            $table->unsignedInteger('longest_streak_days')->default(0);
            $table->date('last_read_date')->nullable();
            $table->timestamps();
        });

        Schema::create('reading_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('activity_date');
            $table->unsignedInteger('reading_seconds')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'activity_date']);
        });

        Schema::create('vocabulary_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dictionary_entry_id')->nullable()->constrained('dictionary_entries')->nullOnDelete();
            $table->foreignId('book_id')->nullable()->constrained('books')->nullOnDelete();
            $table->string('word', 120);
            $table->text('meaning_bn')->nullable();
            $table->text('meaning_en')->nullable();
            $table->string('pronunciation', 191)->nullable();
            $table->text('context_sentence')->nullable();
            $table->unsignedTinyInteger('mastery_level')->default(0); // 0..5
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'word']);
            $table->index(['user_id', 'mastery_level']);
        });

        Schema::create('referrals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referee_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('referral_code', 24);
            $table->unsignedSmallInteger('reward_days')->default(7);
            $table->string('referee_phone', 32)->nullable();
            $table->string('device_id', 128)->nullable();
            $table->string('status', 24)->default('rewarded'); // rewarded|rejected
            $table->string('rejection_reason', 191)->nullable();
            $table->timestamp('rewarded_at')->nullable();
            $table->timestamps();

            $table->index(['referrer_id', 'status', 'created_at']);
            $table->index(['referee_phone', 'status']);
            $table->index(['device_id', 'status']);
        });

        Schema::create('quote_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('highlight_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 32)->default('public');
            $table->string('image_path', 500)->nullable();
            $table->string('status', 24)->default('queued'); // queued|ready|failed
            $table->string('share_token', 40)->unique();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reading_circles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('book_id')->nullable()->constrained('books')->nullOnDelete();
            $table->string('name', 160);
            $table->string('slug', 191)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(true);
            $table->string('status', 24)->default('active'); // active|hidden|archived
            $table->timestamps();

            $table->index(['status', 'is_public']);
        });

        Schema::create('reading_circle_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reading_circle_id')->constrained('reading_circles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 24)->default('member'); // owner|moderator|member
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['reading_circle_id', 'user_id']);
        });

        Schema::create('reading_circle_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reading_circle_id')->constrained('reading_circles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('reading_circle_posts')->nullOnDelete();
            $table->text('body');
            $table->string('status', 24)->default('published'); // published|hidden|removed
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamps();

            $table->index(['reading_circle_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_circle_posts');
        Schema::dropIfExists('reading_circle_members');
        Schema::dropIfExists('reading_circles');
        Schema::dropIfExists('quote_cards');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('vocabulary_entries');
        Schema::dropIfExists('reading_activity_logs');
        Schema::dropIfExists('reading_goals');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('referred_by_user_id');
            $table->dropColumn('referral_code');
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex(['series_slug', 'series_order']);
            $table->dropColumn(['series_name', 'series_slug', 'series_order']);
        });
    }
};
