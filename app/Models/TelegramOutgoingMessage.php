<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramOutgoingMessage extends Model
{
    protected $fillable = [
        'telegram_message_id',
        'target_chat_id',
        'target_chat_username',
        'target_address',
        'reply_to_message_id',
        'body',
        'status',
        'sent_message_id',
        'error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function sourceMessage(): BelongsTo
    {
        return $this->belongsTo(TelegramMessage::class, 'telegram_message_id');
    }
}
