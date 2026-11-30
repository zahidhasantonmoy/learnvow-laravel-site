<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('chapter_number');
            $table->string('title', 255);
            $table->string('title_en', 255)->nullable();
            $table->string('slug', 120);
            $table->string('content_disk', 32)->default('r2');
            $table->string('content_path', 500)->nullable();
            $table->longText('content_html')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedSmallInteger('estimated_minutes')->default(5);
            $table->unsignedInteger('size_bytes')->default(0);
            $table->boolean('is_sample')->default(false);
            $table->timestamps();

            $table->unique(['book_id', 'chapter_number'], 'book_chapters_book_num_unique');
            $table->index(['book_id', 'is_sample']);
        });

        Schema::create('dictionary_entries', function (Blueprint $table) {
            $table->id();
            $table->string('word', 120)->unique();
            $table->string('normalized_word', 120)->index();
            $table->string('pronunciation', 160)->nullable();
            $table->string('part_of_speech', 32)->nullable();
            $table->text('meaning_bn');
            $table->text('meaning_en');
            $table->text('example_bn')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dictionary_entries');
        Schema::dropIfExists('book_chapters');
    }
};
