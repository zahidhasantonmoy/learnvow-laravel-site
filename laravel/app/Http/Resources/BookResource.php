<?php

namespace App\Http\Resources;

use App\Services\BookService;
use App\Support\BnNumeral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cta = app(BookService::class)->resolveReaderCtaState($request->user('sanctum') ?? $request->user(), $this->resource);
        $realReviewsCount = $this->relationLoaded('reviews') ? $this->reviews->count() : $this->rating_count;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'title_en' => $this->title_en,
            'slug' => $this->slug,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'description_en' => $this->description_en,
            'isbn' => $this->isbn,
            'language' => $this->language,
            'price_bdt' => $this->price_bdt,
            'price_formatted' => BnNumeral::formatPrice((int) $this->price_bdt, false),
            'effective_price_bdt' => $this->effectivePricePoisha(),
            'effective_price_formatted' => BnNumeral::formatPrice($this->effectivePricePoisha(), false),
            'active_promotion' => ($promo = $this->activePromotion()) ? [
                'id' => $promo->id,
                'type' => $promo->type,
                'discount_percent' => $promo->discount_percent,
                'promo_price_poisha' => $promo->promo_price_poisha,
                'ends_at' => $promo->ends_at?->toIso8601String(),
            ] : null,
            'is_free' => $this->is_free,
            'is_public_domain' => $this->is_public_domain,
            'is_subscription_included' => $this->is_subscription_included,
            'has_audiobook' => $this->has_audiobook,
            'sample_percent' => $this->sample_percent,
            'sample_excerpt' => $this->sample_excerpt,
            'page_count' => $this->page_count,
            'published_year' => $this->published_year,
            'published_at' => $this->published_at?->toIso8601String(),
            'print_options' => [
                'bd_pod' => $this->bd_pod,
                'intl_pod' => $this->intl_pod,
                'print_pdf' => $this->print_pdf,
            ],
            'rating_avg' => $realReviewsCount > 0 ? (float) $this->rating_avg : null,
            'rating_count' => $realReviewsCount,
            'reads_count' => $this->reads_count,
            'covers' => $this->coverUrls(),
            'author' => new AuthorResource($this->whenLoaded('author')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'name' => $tag->name,
                'name_en' => $tag->name_en,
                'slug' => $tag->slug,
            ])->values()),
            'files' => BookFileResource::collection($this->whenLoaded('files')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'cta' => $cta,
        ];
    }
}
