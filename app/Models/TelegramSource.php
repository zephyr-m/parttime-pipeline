<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramSource extends Model
{
    protected $fillable = [
        'title',
        'source',
        'username',
        'chat_id',
        'is_enabled',
        'import_limit',
        'last_collected_at',
        'last_error',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'last_collected_at' => 'datetime',
        ];
    }
}
