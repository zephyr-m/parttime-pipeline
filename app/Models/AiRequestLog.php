<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRequestLog extends Model
{
    protected $fillable = [
        'telegram_message_id',
        'telegram_ai_suggestion_id',
        'provider',
        'model',
        'status',
        'http_status',
        'duration_ms',
        'request_payload',
        'response_body',
        'response_json',
        'parsed_payload',
        'error',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_json' => 'array',
            'parsed_payload' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function telegramMessage(): BelongsTo
    {
        return $this->belongsTo(TelegramMessage::class);
    }

    public function telegramAiSuggestion(): BelongsTo
    {
        return $this->belongsTo(TelegramAiSuggestion::class);
    }
}
