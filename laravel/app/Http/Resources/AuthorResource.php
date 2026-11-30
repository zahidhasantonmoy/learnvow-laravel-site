<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthorResource extends JsonResource
{
    /**
     * Public author profile only — encrypted KYC, payout numbers, and private document paths are omitted.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pen_name' => $this->pen_name,
            'pen_name_en' => $this->pen_name_en,
            'slug' => $this->slug,
            'bio' => $this->bio,
            'bio_en' => $this->bio_en,
            'type' => $this->type,
            'website_url' => $this->website_url,
            'social_links' => $this->social_links,
            'followers_count' => $this->when(
                isset($this->followers_count),
                fn () => (int) $this->followers_count
            ),
            'books' => BookSummaryResource::collection($this->whenLoaded('books')),
        ];
    }
}
