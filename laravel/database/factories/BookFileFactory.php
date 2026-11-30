<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BookFile>
 */
class BookFileFactory extends Factory
{
    public function definition(): array
    {
        $uuid = Str::uuid()->toString();

        return [
            'book_id' => Book::factory(),
            'type' => 'epub',
            'disk' => 'r2',
            'storage_path' => "books/private/{$uuid}.epub",
            'original_filename' => "{$uuid}.epub",
            'mime_type' => 'application/epub+zip',
            'size_bytes' => fake()->numberBetween(250_000, 4_500_000),
            'checksum_sha256' => hash('sha256', $uuid),
            'chapter_count' => fake()->numberBetween(6, 24),
            'duration_seconds' => null,
            'toc_json' => [
                ['id' => 'ch-1', 'title' => 'Chapter 1', 'order' => 1],
                ['id' => 'ch-2', 'title' => 'Chapter 2', 'order' => 2],
            ],
            'is_fixed_layout' => false,
            'is_active' => true,
        ];
    }
}
