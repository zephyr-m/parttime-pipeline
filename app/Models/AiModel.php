<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    protected $fillable = [
        'provider',
        'model_id',
        'name',
        'description',
        'context_length',
        'prompt_price',
        'completion_price',
        'is_free',
        'is_enabled',
        'raw',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'context_length' => 'integer',
            'is_free' => 'boolean',
            'is_enabled' => 'boolean',
            'raw' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    public static function activeModelId(string $provider): ?string
    {
        return static::query()
            ->where('provider', $provider)
            ->where('is_enabled', true)
            ->value('model_id');
    }

    public static function activeOpenRouterModelId(): ?string
    {
        return static::activeModelId('openrouter');
    }

    public static function activeDeepInfraModelId(): ?string
    {
        return static::activeModelId('deepinfra');
    }

    public static function configuredModelId(string $provider): ?string
    {
        return match ($provider) {
            'openrouter' => static::activeOpenRouterModelId() ?: config('services.openrouter.model'),
            'deepinfra' => static::activeDeepInfraModelId() ?: config('services.deepinfra.model'),
            default => null,
        };
    }
}
