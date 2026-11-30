<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\OfflineDownload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<OfflineDownload>
 */
class OfflineDownloadFactory extends Factory
{
    public function definition(): array
    {
        $token = strtoupper(Str::random(16));

        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'order_id' => null,
            'device_id' => 'device-'.Str::random(8),
            'access_source' => 'owned',
            'is_watermarked' => true,
            'status' => 'ready',
            'storage_disk' => 'r2',
            'storage_path' => "watermarked-epubs/test-{$token}.epub",
            'watermark_token' => $token,
            'watermark_fingerprint' => hash('sha256', $token),
            'file_size_bytes' => 42000,
            'download_count' => 0,
            'max_downloads' => 10,
            'generated_at' => now(),
        ];
    }
}
