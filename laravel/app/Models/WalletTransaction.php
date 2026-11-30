<?php

namespace App\Models;

use Database\Factories\WalletTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class WalletTransaction extends Model
{
    /** @use HasFactory<WalletTransactionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'amount_poisha',
        'balance_after_poisha',
        'reference',
        'reference_type',
        'reference_id',
        'description',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_poisha' => 'integer',
            'balance_after_poisha' => 'integer',
        ];
    }

    /**
     * Append a ledger row atomically. Balance never changes without a ledger row.
     */
    public static function record(
        User $user,
        string $type,
        int $amountPoisha,
        ?string $reference = null,
        ?string $description = null,
        ?Model $referenceModel = null,
        ?User $actor = null,
    ): self {
        return DB::transaction(function () use ($user, $type, $amountPoisha, $reference, $description, $referenceModel, $actor): self {
            $currentBalance = (int) static::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->sum('amount_poisha');

            return static::query()->create([
                'user_id' => $user->id,
                'type' => $type,
                'amount_poisha' => $amountPoisha,
                'balance_after_poisha' => $currentBalance + $amountPoisha,
                'reference' => $reference,
                'reference_type' => $referenceModel?->getMorphClass(),
                'reference_id' => $referenceModel?->getKey(),
                'description' => $description,
                'created_by' => $actor?->id,
            ]);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
