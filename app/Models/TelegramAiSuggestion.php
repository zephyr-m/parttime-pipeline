<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramAiSuggestion extends Model
{
    protected $fillable = [
        'telegram_message_id',
        'provider',
        'status',
        'suggested_status',
        'confidence',
        'reason',
        'title',
        'client_name',
        'format',
        'rate_type',
        'rate_amount',
        'currency',
        'urgency',
        'next_action',
        'notes',
        'extracted',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'integer',
            'rate_amount' => 'integer',
            'extracted' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function telegramMessage(): BelongsTo
    {
        return $this->belongsTo(TelegramMessage::class);
    }
}
