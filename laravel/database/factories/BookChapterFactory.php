<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookChapter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookChapter>
 */
class BookChapterFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->numberBetween(1, 20);
        $paragraphs = fake()->paragraphs(4);
        $html = '<h2>অধ্যায় '.$number.'</h2>'.collect($paragraphs)->map(fn ($p) => '<p>'.$p.'</p>')->implode('');

        return [
            'book_id' => Book::factory(),
            'chapter_number' => $number,
            'title' => 'অধ্যায় '.$number,
            'title_en' => 'Chapter '.$number,
            'slug' => 'chapter-'.$number,
            'content_disk' => 'r2',
            'content_path' => 'books/private/chapters/ch-'.$number.'.xhtml',
            'content_html' => $html,
            'word_count' => 600,
            'estimated_minutes' => 4,
            'size_bytes' => strlen($html),
            'is_sample' => $number === 1,
        ];
    }
}
