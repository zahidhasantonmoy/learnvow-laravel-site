<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotMessage extends Model
{
    public $timestamps = false;

    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    public const SENDER_CUSTOMER = 'customer';

    public const SENDER_BOT = 'bot';

    public const SENDER_HUMAN_AGENT = 'human_agent';

    public const SENDER_SYSTEM = 'system';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'bot_conversation_id',
        'external_message_id',
        'direction',
        'sender_type',
        'body',
        'attachments',
        'model_used',
        'tool_calls',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'tool_calls' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(BotConversation::class, 'bot_conversation_id');
    }
}
