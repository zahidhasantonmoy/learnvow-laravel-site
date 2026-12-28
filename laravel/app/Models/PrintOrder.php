<?php

namespace App\Models;

use Database\Factories\PrintOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintOrder extends Model
{
    /** @use HasFactory<PrintOrderFactory> */
    use HasFactory;

    public const PIPELINE_STATUSES = [
        'received',
        'printing',
        'ready',
        'shipped',
        'delivered',
    ];

    /**
     * Forward-only fulfillment transitions enforced for external Print Partners (PARTNER-007).
     * Supports both `printing -> ready -> delivered` and `printing -> (ready ->) shipped -> delivered`.
     *
     * @var array<string, list<string>>
     */
    public const PARTNER_ALLOWED_TRANSITIONS = [
        'pending' => ['received'],
        'received' => ['received', 'printing'],
        'printing' => ['printing', 'ready', 'shipped'],
        'ready' => ['ready', 'shipped', 'delivered'],
        'shipped' => ['shipped', 'delivered'],
        'delivered' => ['delivered'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'user_id',
        'book_id',
        'print_edition_id',
        'type',
        'payment_method',
        'status',
        'assigned_partner_id',
        'quantity',
        'unit_price_poisha',
        'shipping_poisha',
        'total_poisha',
        'partner_cost_poisha',
        'author_share_poisha',
        'platform_share_poisha',
        'shipping_name',
        'shipping_phone',
        'shipping_address',
        'shipping_city',
        'shipping_country',
        'tracking_number',
        'courier',
        'tracking_notes',
        'shipped_at',
        'delivered_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_poisha' => 'integer',
            'shipping_poisha' => 'integer',
            'total_poisha' => 'integer',
            'partner_cost_poisha' => 'integer',
            'author_share_poisha' => 'integer',
            'platform_share_poisha' => 'integer',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function printEdition(): BelongsTo
    {
        return $this->belongsTo(PrintEdition::class);
    }

    public function assignedPartner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_partner_id');
    }

    public function pdfDownloads(): HasMany
    {
        return $this->hasMany(PdfDownload::class);
    }
}
