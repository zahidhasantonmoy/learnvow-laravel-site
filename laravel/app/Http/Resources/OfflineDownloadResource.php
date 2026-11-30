<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfflineDownloadResource extends JsonResource
{
    /**
     * Raw storage paths are strictly omitted from API responses.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'access_source' => $this->access_source,
            'is_watermarked' => $this->is_watermarked,
            'status' => $this->status,
            'watermark_token' => $this->watermark_token,
            'file_size_bytes' => $this->file_size_bytes,
            'file_size_kb' => max(1, (int) ceil($this->file_size_bytes / 1024)),
            'download_count' => $this->download_count,
            'max_downloads' => $this->max_downloads,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'generated_at' => $this->generated_at?->toIso8601String(),
            'last_downloaded_at' => $this->last_downloaded_at?->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
        ];
    }
}
