<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookFileResource extends JsonResource
{
    /**
     * Raw storage paths and original filenames are strictly omitted.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'chapter_count' => $this->chapter_count,
            'duration_seconds' => $this->duration_seconds,
            'is_fixed_layout' => $this->is_fixed_layout,
        ];
    }
}
