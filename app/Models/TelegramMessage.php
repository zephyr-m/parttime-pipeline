<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TelegramMessage extends Model
{
    protected $fillable = [
        'chat_id',
        'chat_username',
        'chat_title',
        'message_id',
        'message_url',
        'author_id',
        'author_name',
        'text',
        'raw',
        'triage_status',
        'opportunity_id',
        'triage_note',
        'triaged_at',
        'posted_at',
        'collected_at',
    ];

    protected function casts(): array
    {
        return [
            'raw' => 'array',
            'triaged_at' => 'datetime',
            'posted_at' => 'datetime',
            'collected_at' => 'datetime',
        ];
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function outgoingMessages(): HasMany
    {
        return $this->hasMany(TelegramOutgoingMessage::class);
    }

    public function aiSuggestions(): HasMany
    {
        return $this->hasMany(TelegramAiSuggestion::class);
    }
}
