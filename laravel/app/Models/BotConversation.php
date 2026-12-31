<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BotConversation extends Model
{
    public const CHANNEL_MESSENGER = 'messenger';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const CHANNEL_INSTAGRAM = 'instagram';

    public const MODE_BOT_ACTIVE = 'bot_active';

    public const MODE_HUMAN_HANDOFF = 'human_handoff';

    public const MODE_BLOCKED = 'blocked';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'channel',
        'external_user_id',
        'page_or_phone_id',
        'user_id',
        'customer_name',
        'mode',
        'locale',
        'last_user_message_at',
        'last_bot_reply_at',
        'handoff_reason',
        'handoff_at',
        'resumed_by',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_user_message_at' => 'datetime',
            'last_bot_reply_at' => 'datetime',
            'handoff_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resumedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resumed_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BotMessage::class)->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(BotMessage::class)->latestOfMany();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('mode', self::MODE_BOT_ACTIVE);
    }

    public function scopeHandedOff(Builder $query): Builder
    {
        return $query->where('mode', self::MODE_HUMAN_HANDOFF);
    }

    public function isWithinMessagingWindow(): bool
    {
        if ($this->last_user_message_at === null) {
            return false;
        }

        $hours = (int) config('bot.limits.messaging_window_hours', 24);

        return $this->last_user_message_at->gt(now()->subHours($hours));
    }

    public function isBotActive(): bool
    {
        return $this->mode === self::MODE_BOT_ACTIVE;
    }

    public function linkedUser(): ?User
    {
        $link = BotUserLink::query()
            ->where('channel', $this->channel)
            ->where('external_user_id', $this->external_user_id)
            ->with('user')
            ->first();

        return $link?->user;
    }
}
