<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_published_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->nullable()->constrained('books')->nullOnDelete();
            $table->string('channel', 20)->default('facebook')->index(); // facebook | instagram
            $table->string('external_post_id', 191)->unique();
            $table->text('caption')->nullable();
            $table->string('post_url', 500)->nullable();
            $table->string('status', 30)->default('published')->index();
            $table->timestamp('published_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('meta_comment_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 20)->default('facebook')->index(); // facebook | instagram
            $table->string('post_id', 191)->index();
            $table->string('comment_id', 191)->unique();
            $table->string('parent_comment_id', 191)->nullable();
            $table->string('sender_id', 120)->nullable()->index();
            $table->string('sender_name', 160)->nullable();
            $table->text('message');
            $table->foreignId('matched_book_id')->nullable()->constrained('books')->nullOnDelete();
            $table->string('intent', 40)->nullable()->index(); // buyer_price | live_order | free_books | question | pii_leak | spam | abuse | ignored
            $table->string('action_taken', 40)->nullable(); // replied_and_dmed | replied_only | hidden_pii | hidden_spam | ignored
            $table->text('public_reply_text')->nullable();
            $table->boolean('private_dm_sent')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('meta_ad_mappings', function (Blueprint $table): void {
            $table->id();
            $table->string('ad_id', 120)->unique();
            $table->string('ad_name', 160)->nullable();
            $table->foreignId('book_id')->nullable()->constrained('books')->nullOnDelete();
            $table->text('custom_welcome_text')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_ad_mappings');
        Schema::dropIfExists('meta_comment_logs');
        Schema::dropIfExists('meta_published_posts');
    }
};
