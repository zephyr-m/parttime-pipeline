<?php

namespace App\Support\Ai\Triage;

use App\Models\AiRequestLog;
use App\Models\TelegramAiSuggestion;
use App\Models\TelegramMessage;

class AiTriageService
{
    private readonly AiTriageProvider $provider;

    public function __construct(?AiTriageProvider $provider = null)
    {
        $this->provider = $provider ?? $this->defaultProvider();
    }

    public function suggest(TelegramMessage $message): TelegramAiSuggestion
    {
        $suggestion = $this->provider->suggest($message);

        $record = TelegramAiSuggestion::query()->create([
            'telegram_message_id' => $message->id,
            'provider' => $this->provider->name(),
            'status' => 'pending',
            'suggested_status' => $suggestion->suggestedStatus,
            'confidence' => max(0, min(100, $suggestion->confidence)),
            'reason' => $suggestion->reason,
            'title' => $suggestion->title,
            'client_name' => $suggestion->clientName,
            'format' => $suggestion->format,
            'rate_type' => $suggestion->rateType,
            'rate_amount' => $suggestion->rateAmount,
            'currency' => $suggestion->currency,
            'urgency' => $suggestion->urgency,
            'next_action' => $suggestion->nextAction,
            'notes' => $suggestion->notes,
            'extracted' => $suggestion->extracted,
        ]);

        AiRequestLog::query()
            ->where('telegram_message_id', $message->id)
            ->whereNull('telegram_ai_suggestion_id')
            ->where('status', 'success')
            ->latest()
            ->limit(1)
            ->update(['telegram_ai_suggestion_id' => $record->id]);

        return $record;
    }

    private function defaultProvider(): AiTriageProvider
    {
        return match (config('services.ai_triage.provider', 'heuristic')) {
            'openrouter' => new OpenRouterAiTriageProvider(),
            'deepinfra' => new DeepInfraAiTriageProvider(),
            default => new HeuristicAiTriageProvider(),
        };
    }
}
