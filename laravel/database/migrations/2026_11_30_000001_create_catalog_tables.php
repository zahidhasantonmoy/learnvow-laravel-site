<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('pen_name', 191);
            $table->string('pen_name_en', 191)->nullable();
            $table->string('slug', 191)->unique();
            $table->text('bio')->nullable();
            $table->text('bio_en')->nullable();
            $table->string('type', 24)->default('author'); // author|publisher
            $table->string('status', 24)->default('pending'); // pending|approved|rejected|suspended
            $table->unsignedTinyInteger('revenue_share_pct')->default(80);
            $table->string('website_url', 255)->nullable();
            $table->json('social_links')->nullable();

            // Encrypted at rest via Eloquent 'encrypted' casts
            $table->text('nid_number')->nullable();
            $table->text('bkash_number')->nullable();
            $table->text('bank_account_name')->nullable();
            $table->text('bank_account_number')->nullable();
            $table->text('bank_name')->nullable();
            $table->text('bank_branch')->nullable();
            $table->text('bank_routing_number')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('name_en', 120);
            $table->string('slug', 191)->unique();
            $table->text('description')->nullable();
            $table->text('description_en')->nullable();
            $table->string('icon', 64)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_en', 100)->nullable();
            $table->string('slug', 191)->unique();
            $table->timestamps();
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 191);
            $table->string('title_en', 191)->nullable();
            $table->string('slug', 191)->unique();
            $table->string('subtitle', 255)->nullable();
            $table->text('description')->nullable();
            $table->text('description_en')->nullable();
            $table->string('isbn', 32)->nullable()->unique();
            $table->string('language', 10)->default('bn');
            $table->json('rights_territories')->nullable();

            // Money stored in integer poisha (e.g. ৳150 = 15000)
            $table->unsignedInteger('price_bdt')->default(0);
            $table->boolean('is_free')->default(false);
            $table->boolean('is_public_domain')->default(false);
            $table->boolean('is_subscription_included')->default(true);
            $table->boolean('has_audiobook')->default(false);
            $table->unsignedTinyInteger('sample_percent')->default(10);
            $table->unsignedInteger('page_count')->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();

            // draft|in_review|published|rejected|taken_down
            $table->string('status', 24)->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();

            // Print opt-in flags
            $table->boolean('bd_pod')->default(false);
            $table->boolean('intl_pod')->default(false);
            $table->boolean('print_pdf')->default(false);

            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('reads_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'category_id'], 'books_status_category_idx');
            $table->index(['author_id', 'status']);
            $table->index(['is_free', 'status']);

            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
                $table->fullText(['title', 'title_en', 'description'], 'books_fulltext_search');
            }
        });

        Schema::create('book_tag', function (Blueprint $table) {
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();

            $table->primary(['book_id', 'tag_id']);
        });

        Schema::create('book_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24); // epub|pdf|audiobook|sample_epub|print_ready_pdf
            $table->string('disk', 32)->default('r2');
            $table->string('storage_path', 500);
            $table->string('original_filename', 255)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('checksum_sha256', 64)->nullable();
            $table->unsignedSmallInteger('chapter_count')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->json('toc_json')->nullable();
            $table->boolean('is_fixed_layout')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['book_id', 'type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_files');
        Schema::dropIfExists('book_tag');
        Schema::dropIfExists('books');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('authors');
    }
};
