<?php

namespace App\Models;

use App\Observers\BookObserver;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[ObservedBy(BookObserver::class)]
class Book extends Model implements HasMedia
{
    /** @use HasFactory<BookFactory> */
    use HasFactory, InteractsWithMedia, Searchable, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'author_id',
        'category_id',
        'title',
        'title_en',
        'slug',
        'subtitle',
        'series_name',
        'series_slug',
        'series_order',
        'description',
        'description_en',
        'search_aliases',
        'sample_excerpt',
        'isbn',
        'language',
        'rights_territories',
        'price_bdt',
        'is_free',
        'is_public_domain',
        'is_subscription_included',
        'has_audiobook',
        'book_type',
        'sample_percent',
        'page_count',
        'published_year',
        'publisher',
        'cover_public_path',
        'license_json',
        'status',
        'rejection_reason',
        'approved_by',
        'published_at',
        'is_preorder',
        'release_at',
        'author_contract_accepted_at',
        'author_contract_version',
        'bd_pod',
        'intl_pod',
        'print_pdf',
        'rating_avg',
        'rating_count',
        'reads_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rights_territories' => 'array',
            'price_bdt' => 'integer',
            'is_free' => 'boolean',
            'is_public_domain' => 'boolean',
            'is_subscription_included' => 'boolean',
            'has_audiobook' => 'boolean',
            'sample_percent' => 'integer',
            'series_order' => 'integer',
            'page_count' => 'integer',
            'published_year' => 'integer',
            'license_json' => 'array',
            'published_at' => 'datetime',
            'is_preorder' => 'boolean',
            'release_at' => 'datetime',
            'author_contract_accepted_at' => 'datetime',
            'bd_pod' => 'boolean',
            'intl_pod' => 'boolean',
            'print_pdf' => 'boolean',
            'rating_avg' => 'decimal:2',
            'rating_count' => 'integer',
            'reads_count' => 'integer',
        ];
    }

    /**
     * Columns indexed by Laravel Scout (real columns on `books` for the database driver,
     * with `search_aliases` holding Bengali + English + transliterated author/title aliases).
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'title_en' => $this->title_en,
            'description' => $this->description,
            'search_aliases' => $this->search_aliases,
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return $this->status === 'published';
    }

    /**
     * @return array{thumb: ?string, card: ?string, detail: ?string}
     */
    public function coverUrls(): array
    {
        $media = $this->getFirstMedia('cover');

        if ($media !== null) {
            return [
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'card' => $media->hasGeneratedConversion('card') ? $media->getUrl('card') : $media->getUrl(),
                'detail' => $media->hasGeneratedConversion('detail') ? $media->getUrl('detail') : $media->getUrl(),
            ];
        }

        if (! empty($this->cover_public_path)) {
            $prefix = trim((string) $this->cover_public_path, '/');

            if ($prefix !== '') {
                if (is_file(public_path("{$prefix}/card.webp")) || is_file(public_path("{$prefix}/thumb.webp"))) {
                    return [
                        'thumb' => url("{$prefix}/thumb.webp"),
                        'card' => url("{$prefix}/card.webp"),
                        'detail' => url("{$prefix}/detail.webp"),
                    ];
                }

                $baseUrl = rtrim((string) (config('filesystems.disks.r2_public.url') ?: env('R2_PUBLIC_URL', '')), '/');

                if ($baseUrl !== '') {
                    return [
                        'thumb' => "{$baseUrl}/{$prefix}/thumb.webp",
                        'card' => "{$baseUrl}/{$prefix}/card.webp",
                        'detail' => "{$baseUrl}/{$prefix}/detail.webp",
                    ];
                }

                if (str_starts_with($prefix, 'covers/')) {
                    return [
                        'thumb' => url("{$prefix}/thumb.webp"),
                        'card' => url("{$prefix}/card.webp"),
                        'detail' => url("{$prefix}/detail.webp"),
                    ];
                }
            }
        }

        return ['thumb' => null, 'card' => null, 'detail' => null];
    }

    /**
     * Normalized copyright & license metadata for /books/{slug}/license.
     *
     * @return array<string, mixed>
     */
    public function resolvedLicense(): array
    {
        $stored = is_array($this->license_json) ? $this->license_json : [];

        $defaultType = $this->is_public_domain
            ? 'Public Domain'
            : ($this->is_free ? 'Free Licensed Edition' : 'All Rights Reserved (Licensed on LearnVow)');

        return array_merge([
            'license_type' => $defaultType,
            'decision' => $this->is_public_domain
                ? 'LearnVow-এ ব্যবহার করা যাবে — Public Domain (DRM-Free)'
                : 'Licensed for digital reading on LearnVow',
            'tier' => $this->is_public_domain ? 'Tier 1' : 'Standard',
            'copyright_status' => $this->is_public_domain
                ? 'Public Domain under Bangladesh Copyright Act 2023 (life + 60 years).'
                : 'Copyright protected by the author/publisher. Licensed exclusively for authorized LearnVow readers.',
            'bd_status' => $this->is_public_domain ? 'Public Domain in Bangladesh' : 'Copyright protected in Bangladesh',
            'intl_status' => $this->is_public_domain ? 'Public Domain internationally' : 'Copyright protected internationally',
            'commercial_use' => $this->is_public_domain ? 'অনুমোদিত' : 'অনুমোদিত নয় (ব্যক্তিগত পাঠের জন্য)',
            'derivative' => $this->is_public_domain ? 'অনুমোদিত' : 'অনুমোদিত নয়',
            'share_alike' => 'না',
            'attribution' => $this->is_public_domain
                ? 'Public Domain — no attribution legally required; crediting the author is customary.'
                : 'Author attribution required.',
            'source_name' => null,
            'source_url' => null,
            'edition' => null,
            'publisher' => $this->publisher,
            'published_year' => $this->published_year,
            'format' => null,
            'verification_notes' => null,
            'verified_at' => null,
            'notes' => null,
            'takedown_contact' => 'copyright@vynixcore.top',
        ], array_filter($stored, fn (mixed $v): bool => $v !== null && $v !== ''));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Quality matches scripts/prepare_r2_books.py: the small covers are rendered far
        // below their pixel size, so high quality there is transfer weight nobody sees.
        $this->addMediaConversion('thumb')->width(180)->format('webp')->quality(72);
        $this->addMediaConversion('card')->width(360)->format('webp')->quality(76);
        $this->addMediaConversion('detail')->width(720)->format('webp')->quality(82);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function isUnreleasedPreorder(): bool
    {
        return $this->is_preorder && $this->release_at !== null && $this->release_at->isFuture();
    }

    public function isAuthorSuspended(): bool
    {
        $this->loadMissing('author:id,user_id,status');

        return $this->author?->status === 'suspended';
    }

    public function activePromotion(): ?AuthorPromotion
    {
        if ($this->relationLoaded('promotions')) {
            return $this->promotions
                ->first(fn (AuthorPromotion $promo): bool => $promo->isCurrentlyRunning());
        }

        return $this->promotions()->currentlyRunning()->latest('id')->first();
    }

    public function hasActiveFreePromotion(): bool
    {
        $promo = $this->activePromotion();

        return $promo !== null && $promo->type === 'free_days';
    }

    public function effectivePricePoisha(): int
    {
        if ($this->is_free || $this->is_public_domain) {
            return 0;
        }

        $promo = $this->activePromotion();
        if ($promo !== null) {
            return $promo->effectivePricePoisha((int) $this->price_bdt);
        }

        return (int) $this->price_bdt;
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(AuthorPromotion::class);
    }

    public function audiobookProgress(): HasMany
    {
        return $this->hasMany(AudiobookProgress::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'book_tag');
    }

    public function files(): HasMany
    {
        return $this->hasMany(BookFile::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(BookChapter::class)->orderBy('chapter_number');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function userBooks(): HasMany
    {
        return $this->hasMany(UserBook::class);
    }

    public function readingProgress(): HasMany
    {
        return $this->hasMany(ReadingProgress::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function highlights(): HasMany
    {
        return $this->hasMany(Highlight::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class, 'collection_books')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    public function printEditions(): HasMany
    {
        return $this->hasMany(PrintEdition::class);
    }

    public function printOrders(): HasMany
    {
        return $this->hasMany(PrintOrder::class);
    }

    public function pdfDownloads(): HasMany
    {
        return $this->hasMany(PdfDownload::class);
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(AuthorEarning::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }
}
