<?php

namespace App\Models;

use App\Support\OpportunityOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opportunity extends Model
{
    protected $fillable = [
        'title',
        'client_name',
        'source',
        'source_url',
        'contact_name',
        'contact_url',
        'format',
        'hours_per_week',
        'rate_type',
        'rate_amount',
        'currency',
        'timezone',
        'urgency',
        'status',
        'next_action',
        'follow_up_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_at' => 'datetime',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(OpportunityEvent::class);
    }

    public function telegramMessages(): HasMany
    {
        return $this->hasMany(TelegramMessage::class);
    }

    public function markStatus(string $status): void
    {
        $this->update(['status' => $status]);

        $this->events()->create([
            'type' => 'status_change',
            'body' => 'Статус изменён на: ' . (OpportunityOptions::statuses()[$status] ?? $status),
            'happened_at' => now(),
        ]);
    }
}
