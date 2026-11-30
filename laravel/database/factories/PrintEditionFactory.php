<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\PrintEdition;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PrintEdition>
 */
class PrintEditionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'edition_type' => 'bd_pod',
            'print_file_disk' => 'r2',
            'print_file_path' => 'print-masters/'.Str::uuid()->toString().'.pdf',
            'trim_size' => '5.5x8.5',
            'paper_type' => '80gsm Cream Offset',
            'binding' => 'paperback',
            'page_count' => 220,
            'price_poisha' => 35000,
            'is_active' => true,
        ];
    }
}
