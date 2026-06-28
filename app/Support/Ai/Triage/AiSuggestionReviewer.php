<?php

namespace App\Support\Ai\Triage;

use App\Models\Opportunity;
use App\Models\TelegramAiSuggestion;
use App\Models\TelegramMessage;

class AiSuggestionReviewer
{
    public static function accept(TelegramAiSuggestion $suggestion): void
    {
        $message = $suggestion->telegramMessage;

        if ($message === null) {
            return;
        }

        if ($suggestion->suggested_status === 'accepted') {
            static::acceptAsOpportunity($message, $suggestion);
        } else {
            $message->update([
                'triage_status' => $suggestion->suggested_status,
                'triage_note' => $suggestion->reason,
                'triaged_at' => now(),
            ]);
        }

        $suggestion->update([
            'status' => 'accepted',
            'reviewed_at' => now(),
        ]);
    }

    public static function reject(TelegramAiSuggestion $suggestion): void
    {
        $suggestion->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
        ]);
    }

    private static function acceptAsOpportunity(TelegramMessage $message, TelegramAiSuggestion $suggestion): void
    {
        $opportunity = $message->opportunity;

        if ($opportunity === null) {
            $opportunity = Opportunity::query()->create([
                'title' => $suggestion->title ?: static::defaultTitle($message),
                'client_name' => $suggestion->client_name,
                'source' => $message->chat_title ?: $message->chat_username ?: 'Telegram',
                'source_url' => $message->message_url,
                'contact_name' => $message->author_name,
                'contact_url' => $message->message_url,
                'format' => $suggestion->format ?: 'part_time',
                'rate_type' => $suggestion->rate_type ?: 'monthly',
                'rate_amount' => $suggestion->rate_amount,
                'currency' => $suggestion->currency ?: 'KZT',
                'urgency' => $suggestion->urgency ?: 'normal',
                'next_action' => $suggestion->next_action ?: 'Ответить в Telegram',
                'notes' => $suggestion->notes ?: $message->text,
                'status' => 'found',
            ]);
        }

        $message->update([
            'triage_status' => 'accepted',
            'opportunity_id' => $opportunity->id,
            'triage_note' => $suggestion->reason,
            'triaged_at' => now(),
        ]);
    }

    private static function defaultTitle(TelegramMessage $message): string
    {
        $text = trim((string) $message->text);

        if ($text === '') {
            return 'Telegram: ' . ($message->chat_title ?: 'сообщение');
        }

        return mb_substr(preg_replace('/\s+/', ' ', $text), 0, 80);
    }
}
