<?php

namespace App\Models;

use Database\Factories\BookFactory;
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
        'description',
        'description_en',
        'isbn',
        'language',
        'rights_territories',
        'price_bdt',
        'is_free',
        'is_public_domain',
        'is_subscription_included',
        'has_audiobook',
        'sample_percent',
        'page_count',
        'published_year',
        'status',
        'rejection_reason',
        'approved_by',
        'published_at',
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
            'page_count' => 'integer',
            'published_year' => 'integer',
            'published_at' => 'datetime',
            'bd_pod' => 'boolean',
            'intl_pod' => 'boolean',
            'print_pdf' => 'boolean',
            'rating_avg' => 'decimal:2',
            'rating_count' => 'integer',
            'reads_count' => 'integer',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'title_en' => $this->title_en,
            'description' => $this->description,
            'author_pen_name' => $this->author?->pen_name,
            'author_pen_name_en' => $this->author?->pen_name_en,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(180)->format('webp');
        $this->addMediaConversion('card')->width(360)->format('webp');
        $this->addMediaConversion('detail')->width(720)->format('webp');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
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
