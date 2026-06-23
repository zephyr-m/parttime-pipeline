<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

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
}
