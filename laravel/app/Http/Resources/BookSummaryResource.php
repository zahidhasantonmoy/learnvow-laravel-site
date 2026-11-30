<?php

namespace App\Http\Resources;

use App\Support\BnNumeral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'title_en' => $this->title_en,
            'slug' => $this->slug,
            'language' => $this->language,
            'price_bdt' => $this->price_bdt,
            'price_formatted' => BnNumeral::formatPrice((int) $this->price_bdt, false),
            'is_free' => $this->is_free,
            'is_public_domain' => $this->is_public_domain,
            'is_subscription_included' => $this->is_subscription_included,
            'has_audiobook' => $this->has_audiobook,
            'page_count' => $this->page_count,
            'published_year' => $this->published_year,
            'rating_avg' => $this->rating_count > 0 ? (float) $this->rating_avg : null,
            'rating_count' => $this->rating_count,
            'reads_count' => $this->reads_count,
            'covers' => $this->coverUrls(),
            'author' => $this->whenLoaded('author', fn () => [
                'id' => $this->author->id,
                'pen_name' => $this->author->pen_name,
                'pen_name_en' => $this->author->pen_name_en,
                'slug' => $this->author->slug,
            ]),
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
