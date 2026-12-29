<?php

namespace App\Models;

use App\Support\CatalogCache;
use Database\Factories\AuthorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'pen_name',
        'pen_name_en',
        'slug',
        'bio',
        'bio_en',
        'type',
        'status',
        'revenue_share_pct',
        'website_url',
        'social_links',
        'nid_number',
        'bkash_number',
        'bank_account_name',
        'bank_account_number',
        'bank_name',
        'bank_branch',
        'bank_routing_number',
        'id_document_disk',
        'id_document_path',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    /**
     * Payout & KYC fields are never serialized by default.
     *
     * @var list<string>
     */
    protected $hidden = [
        'nid_number',
        'bkash_number',
        'bank_account_name',
        'bank_account_number',
        'bank_name',
        'bank_branch',
        'bank_routing_number',
        'id_document_path',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            CatalogCache::flush();
        });
        static::deleted(static function (): void {
            CatalogCache::flush();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revenue_share_pct' => 'integer',
            'social_links' => 'array',
            'nid_number' => 'encrypted',
            'bkash_number' => 'encrypted',
            'bank_account_name' => 'encrypted',
            'bank_account_number' => 'encrypted',
            'bank_name' => 'encrypted',
            'bank_branch' => 'encrypted',
            'bank_routing_number' => 'encrypted',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(AuthorEarning::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(AuthorPayout::class);
    }

    public function followers(): HasMany
    {
        return $this->hasMany(Follow::class);
    }
}
