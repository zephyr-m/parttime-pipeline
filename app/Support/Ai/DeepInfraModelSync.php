<?php

namespace App\Support\Ai;

use App\Models\AiModel;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DeepInfraModelSync
{
    public static function sync(): int
    {
        $key = config('services.deepinfra.key');

        if (! is_string($key) || trim($key) === '') {
            throw new RuntimeException('DEEPINFRA_API_KEY is empty.');
        }

        $response = Http::timeout(60)
            ->acceptJson()
            ->withToken($key)
            ->get(rtrim((string) config('services.deepinfra.base_url'), '/') . '/models');

        if (! $response->successful()) {
            throw new RuntimeException('DeepInfra models error: ' . $response->status() . ' ' . $response->body());
        }

        $models = $response->json('data');

        if (! is_array($models)) {
            throw new RuntimeException('DeepInfra models response has no data array.');
        }

        foreach ($models as $model) {
            if (! is_array($model) || ! is_string($model['id'] ?? null)) {
                continue;
            }

            AiModel::query()->updateOrCreate(
                [
                    'provider' => 'deepinfra',
                    'model_id' => $model['id'],
                ],
                [
                    'name' => $model['id'],
                    'description' => $model['owned_by'] ?? null,
                    'raw' => $model,
                    'synced_at' => now(),
                ],
            );
        }

        return count($models);
    }
}
