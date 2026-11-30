<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\PdfDownload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PdfDownload>
 */
class PdfDownloadFactory extends Factory
{
    public function definition(): array
    {
        $token = Str::random(40);

        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'order_id' => null,
            'print_order_id' => null,
            'watermarked_disk' => 'r2',
            'watermarked_path' => "watermarked-pdfs/{$token}.pdf",
            'watermark_token' => $token,
            'download_count' => 0,
            'max_downloads' => 5,
            'last_downloaded_at' => null,
            'revoked_at' => null,
        ];
    }
}
