<?php

namespace App\Models;

use Database\Factories\OfflineDownloadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineDownload extends Model
{
    /** @use HasFactory<OfflineDownloadFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'book_id',
        'order_id',
        'device_id',
        'access_source',
        'is_watermarked',
        'status',
        'storage_disk',
        'storage_path',
        'watermark_token',
        'watermark_fingerprint',
        'file_size_bytes',
        'download_count',
        'max_downloads',
        'expires_at',
        'generated_at',
        'last_downloaded_at',
        'revoked_at',
        'revoked_reason',
    ];

    /**
     * Raw private watermarked EPUB paths MUST NEVER appear in any serialized response.
     *
     * @var list<string>
     */
    protected $hidden = [
        'storage_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_watermarked' => 'boolean',
            'file_size_bytes' => 'integer',
            'download_count' => 'integer',
            'max_downloads' => 'integer',
            'expires_at' => 'datetime',
            'generated_at' => 'datetime',
            'last_downloaded_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null || $this->status === 'revoked';
    }

    public function hasRemainingDownloads(): bool
    {
        return $this->download_count < $this->max_downloads;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
