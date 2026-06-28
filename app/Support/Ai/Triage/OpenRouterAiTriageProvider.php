<?php

namespace App\Support\Ai\Triage;

use App\Models\AiRequestLog;
use App\Models\AiModel;
use App\Models\TelegramMessage;
use App\Support\Ai\PromptLibrary;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class OpenRouterAiTriageProvider implements AiTriageProvider
{
    public function name(): string
    {
        return 'openrouter:' . $this->model();
    }

    public function suggest(TelegramMessage $message): AiTriageSuggestion
    {
        $key = config('services.openrouter.key');

        if (! is_string($key) || trim($key) === '') {
            throw new RuntimeException('OPENROUTER_API_KEY is empty.');
        }

        $startedAt = now();
        $payload = [
            'model' => $this->model(),
            'temperature' => 0.1,
            'max_tokens' => 900,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $this->systemPrompt(),
                ],
                [
                    'role' => 'user',
                    'content' => $this->userPrompt($message),
                ],
            ],
        ];

        $log = AiRequestLog::query()->create([
            'telegram_message_id' => $message->id,
            'provider' => 'openrouter',
            'model' => $this->model(),
            'status' => 'running',
            'request_payload' => $payload,
            'started_at' => $startedAt,
        ]);

        try {
            $response = Http::timeout(60)
                ->acceptJson()
                ->withToken($key)
                ->withHeaders($this->headers())
                ->post(rtrim((string) config('services.openrouter.base_url'), '/') . '/chat/completions', $payload);

            $log->update([
                'http_status' => $response->status(),
                'response_body' => $response->body(),
                'response_json' => $response->json(),
                'duration_ms' => (int) $startedAt->diffInMilliseconds(now()),
                'finished_at' => now(),
            ]);

            if (! $response->successful()) {
                throw new RuntimeException($this->errorMessage($response->status(), $response->json(), $response->body()));
            }

            $content = data_get($response->json(), 'choices.0.message.content');

            if (! is_string($content) || trim($content) === '') {
                throw new RuntimeException('OpenRouter returned empty content.');
            }

            $suggestion = $this->fromJson($content, $message);

            $log->update([
                'status' => 'success',
                'parsed_payload' => $suggestion->toArray(),
                'duration_ms' => (int) $startedAt->diffInMilliseconds(now()),
                'finished_at' => now(),
            ]);

            return $suggestion;
        } catch (Throwable $exception) {
            $log->update([
                'status' => 'failed',
                'error' => $exception->getMessage(),
                'duration_ms' => (int) $startedAt->diffInMilliseconds(now()),
                'finished_at' => now(),
            ]);

            throw $exception;
        }
    }

    private function headers(): array
    {
        return array_filter([
            'HTTP-Referer' => config('services.openrouter.site_url'),
            'X-Title' => config('services.openrouter.app_name'),
        ], fn ($value): bool => filled($value));
    }

    private function errorMessage(int $status, ?array $json, string $body): string
    {
        $message = data_get($json, 'error.message');
        $raw = data_get($json, 'error.metadata.raw');

        if ($status === 429) {
            return 'OpenRouter rate limit: ' . ($raw ?: $message ?: 'model is temporarily rate-limited');
        }

        return 'OpenRouter error: ' . $status . ' ' . ($message ?: $body);
    }

    private function model(): string
    {
        return AiModel::activeOpenRouterModelId()
            ?: (string) config('services.openrouter.model', 'google/gemma-4-31b-it:free');
    }

    private function systemPrompt(): string
    {
        return PromptLibrary::telegramTriageSystem();

        return <<<'PROMPT'
Ты помощник для разбора Telegram-вакансий на part-time работу PHP/Laravel/backend разработчика.

Верни только валидный JSON без markdown.

Схема:
{
  "suggested_status": "accepted|ignored|later|manual_reply",
  "confidence": 0-100,
  "reason": "коротко по-русски",
  "title": "короткое название заявки или null",
  "client_name": "клиент/компания или null",
  "format": "part_time|contract|freelance|consulting|null",
  "rate_type": "hourly|fixed|monthly|null",
  "rate_amount": number|null,
  "currency": "KZT|USD|RUB|null",
  "urgency": "low|normal|hot|urgent|null",
  "next_action": "что сделать дальше или null",
  "notes": "краткая выжимка или null",
  "extracted": {
    "stack": ["php", "laravel"],
    "risks": ["..."],
    "contact": "... или null",
    "is_part_time": true|false|null
  }
}

Правила:
- accepted: похоже на подходящий part-time/contract/freelance backend/PHP/Laravel лид.
- ignored: нерелевантно, реклама, full-time only, не разработка, слишком мутно без пользы.
- later: потенциально интересно, но нужно проверить условия.
- manual_reply: отклик через бота, форму, комментарии или другой ручной сценарий.
- Не выдумывай бюджет, компанию и стек. Если не видно, ставь null.
- confidence не завышай: если есть сомнения, 45-70.
PROMPT;
    }

    private function userPrompt(TelegramMessage $message): string
    {
        return json_encode([
            'chat_title' => $message->chat_title,
            'chat_username' => $message->chat_username,
            'author_name' => $message->author_name,
            'posted_at' => $message->posted_at?->toISOString(),
            'message_url' => $message->message_url,
            'text' => $message->text,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    private function fromJson(string $content, TelegramMessage $message): AiTriageSuggestion
    {
        try {
            $data = json_decode($this->cleanJson($content), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new RuntimeException('OpenRouter returned invalid JSON: ' . $exception->getMessage() . "\n" . $content);
        }

        $status = $this->validOption($data['suggested_status'] ?? null, ['accepted', 'ignored', 'later', 'manual_reply'], 'later');

        return new AiTriageSuggestion(
            suggestedStatus: $status,
            confidence: max(0, min(100, (int) ($data['confidence'] ?? 50))),
            reason: $this->stringOrDefault($data['reason'] ?? null, 'Модель не указала причину.'),
            title: $this->nullableString($data['title'] ?? null) ?? $this->fallbackTitle($message, $status),
            clientName: $this->nullableString($data['client_name'] ?? null),
            format: $this->validOption($data['format'] ?? null, ['part_time', 'full_time', 'contract', 'freelance', 'consulting'], null),
            rateType: $this->validOption($data['rate_type'] ?? null, ['hourly', 'fixed', 'monthly'], null),
            rateAmount: is_numeric($data['rate_amount'] ?? null) ? (int) $data['rate_amount'] : null,
            currency: $this->validOption($data['currency'] ?? null, ['KZT', 'USD', 'RUB'], null),
            urgency: $this->validOption($data['urgency'] ?? null, ['low', 'normal', 'hot', 'urgent'], null),
            nextAction: $this->nullableString($data['next_action'] ?? null),
            notes: $this->nullableString($data['notes'] ?? null),
            extracted: is_array($data['extracted'] ?? null) ? $data['extracted'] : [],
        );
    }

    private function cleanJson(string $content): string
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*/', '', $content);
        $content = preg_replace('/\s*```$/', '', $content);

        return trim((string) $content);
    }

    private function validOption(mixed $value, array $allowed, ?string $default): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function stringOrDefault(mixed $value, string $default): string
    {
        return $this->nullableString($value) ?? $default;
    }

    private function fallbackTitle(TelegramMessage $message, string $status): ?string
    {
        if ($status !== 'accepted') {
            return null;
        }

        $text = trim((string) $message->text);

        if ($text === '') {
            return 'Telegram: ' . ($message->chat_title ?: 'сообщение');
        }

        return mb_substr(preg_replace('/\s+/', ' ', $text), 0, 80);
    }
}
