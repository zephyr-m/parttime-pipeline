<?php

namespace App\Support\Ai;

use App\Models\AiModel;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenRouterModelSync
{
    public static function sync(): int
    {
        $response = Http::timeout(60)
            ->acceptJson()
            ->get(rtrim((string) config('services.openrouter.base_url'), '/') . '/models');

        if (! $response->successful()) {
            throw new RuntimeException('OpenRouter models error: ' . $response->status() . ' ' . $response->body());
        }

        $models = $response->json('data');

        if (! is_array($models)) {
            throw new RuntimeException('OpenRouter models response has no data array.');
        }

        foreach ($models as $model) {
            if (! is_array($model) || ! is_string($model['id'] ?? null)) {
                continue;
            }

            $promptPrice = data_get($model, 'pricing.prompt');
            $completionPrice = data_get($model, 'pricing.completion');

            AiModel::query()->updateOrCreate(
                [
                    'provider' => 'openrouter',
                    'model_id' => $model['id'],
                ],
                [
                    'name' => $model['name'] ?? $model['id'],
                    'description' => $model['description'] ?? null,
                    'context_length' => $model['context_length'] ?? null,
                    'prompt_price' => is_scalar($promptPrice) ? (string) $promptPrice : null,
                    'completion_price' => is_scalar($completionPrice) ? (string) $completionPrice : null,
                    'is_free' => static::isFree($promptPrice, $completionPrice),
                    'raw' => $model,
                    'synced_at' => now(),
                ],
            );
        }

        return count($models);
    }

    private static function isFree(mixed $promptPrice, mixed $completionPrice): bool
    {
        return is_numeric($promptPrice)
            && is_numeric($completionPrice)
            && (float) $promptPrice === 0.0
            && (float) $completionPrice === 0.0;
    }
}
