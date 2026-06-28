<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemCommandRun extends Model
{
    protected $fillable = [
        'name',
        'command',
        'status',
        'exit_code',
        'output',
        'error_output',
        'duration_ms',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
