<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTriageRun extends Model
{
    protected $fillable = [
        'status',
        'provider',
        'model',
        'source_status',
        'limit',
        'total',
        'processed',
        'created',
        'failed',
        'current_telegram_message_id',
        'last_error',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'limit' => 'integer',
            'total' => 'integer',
            'processed' => 'integer',
            'created' => 'integer',
            'failed' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function currentTelegramMessage(): BelongsTo
    {
        return $this->belongsTo(TelegramMessage::class, 'current_telegram_message_id');
    }
}
