<?php

namespace App\Support\Ai\Triage;

use App\Models\TelegramMessage;

class HeuristicAiTriageProvider implements AiTriageProvider
{
    public function name(): string
    {
        return 'heuristic';
    }

    public function suggest(TelegramMessage $message): AiTriageSuggestion
    {
        $text = mb_strtolower((string) $message->text);
        $budget = $this->extractBudget($text);
        $stack = $this->extractStack($text);
        $isPartTime = $this->containsAny($text, ['part-time', 'part time', 'парт', 'частичная', 'несколько часов', '20 часов']);
        $isRelevantStack = $this->containsAny($text, ['php', 'laravel', 'yii', 'yii2', 'symfony', 'backend', 'бекенд', 'fullstack', 'react', 'vue']);
        $isStrongStack = $this->containsAny($text, ['yii2', 'yii 2', 'laravel', 'php']);
        $isNoise = $this->containsAny($text, ['обучение с нуля', 'стажировка без оплаты', 'реклама', 'розыгрыш', 'продаю курс', 'платный курс']);
        $isFullTimeOnly = $this->containsAny($text, ['full-time', 'full time', 'полный день', 'офис 5/2', 'офисе 5/2']);
        $hasFormatRisk = $this->containsAny($text, ['#гибрид', 'гибрид', 'офис', 'релокац']);
        $needsManualReply = $this->containsAny($text, ['бот', 'заполнить форму', 'гугл форму', 'google form', 'комментарии', 'в комментариях']);

        if ($isNoise) {
            return $this->suggestIgnored('Похоже на шум, рекламу или нерелевантное сообщение.', $stack, $budget);
        }

        if ($needsManualReply && ! $isRelevantStack) {
            return $this->suggestIgnored('Есть форма отклика, но сама вакансия не похожа на релевантную.', $stack, $budget);
        }

        if ($needsManualReply) {
            return $this->suggestManualReply($stack, $budget);
        }

        if ($isRelevantStack && $hasFormatRisk && $isStrongStack) {
            return new AiTriageSuggestion(
                suggestedStatus: 'later',
                confidence: 72,
                reason: 'Стек очень релевантный, но есть риск по формату работы: офис, гибрид или релокация.',
                title: $this->titleFromMessage($message),
                format: 'full_time',
                rateType: $budget === null ? 'monthly' : 'fixed',
                rateAmount: $budget,
                currency: $budget === null ? 'RUB' : $this->extractCurrency($text),
                urgency: 'normal',
                nextAction: 'Проверить, возможна ли удалёнка',
                notes: $message->text,
                extracted: [
                    'stack' => $stack,
                    'risks' => ['format'],
                ],
            );
        }

        if ($isRelevantStack && ($isPartTime || ! $isFullTimeOnly)) {
            return new AiTriageSuggestion(
                suggestedStatus: 'accepted',
                confidence: $isPartTime ? 78 : 64,
                reason: $isPartTime
                    ? 'Есть релевантный стек и признаки part-time.'
                    : 'Стек похож на релевантный, но формат нужно проверить руками.',
                title: $this->titleFromMessage($message),
                format: $isPartTime ? 'part_time' : 'contract',
                rateType: $budget === null ? 'monthly' : 'fixed',
                rateAmount: $budget,
                currency: $budget === null ? 'KZT' : $this->extractCurrency($text),
                urgency: $this->containsAny($text, ['срочно', 'urgent', 'asap']) ? 'urgent' : 'normal',
                nextAction: 'Ответить в Telegram',
                notes: $message->text,
                extracted: [
                    'stack' => $stack,
                    'part_time' => $isPartTime,
                    'full_time_only' => $isFullTimeOnly,
                ],
            );
        }

        if ($isRelevantStack) {
            return new AiTriageSuggestion(
                suggestedStatus: 'later',
                confidence: 58,
                reason: 'Стек похож на релевантный, но формат или условия неочевидны.',
                title: $this->titleFromMessage($message),
                format: 'contract',
                rateType: $budget === null ? 'monthly' : 'fixed',
                rateAmount: $budget,
                currency: $budget === null ? 'KZT' : $this->extractCurrency($text),
                urgency: 'normal',
                nextAction: 'Проверить условия',
                notes: $message->text,
                extracted: ['stack' => $stack],
            );
        }

        return $this->suggestIgnored('Не нашёл явных признаков релевантной part-time/backend заявки.', $stack, $budget);
    }

    private function suggestIgnored(string $reason, array $stack, ?int $budget): AiTriageSuggestion
    {
        return new AiTriageSuggestion(
            suggestedStatus: 'ignored',
            confidence: 70,
            reason: $reason,
            rateAmount: $budget,
            currency: 'KZT',
            extracted: ['stack' => $stack],
        );
    }

    private function suggestManualReply(array $stack, ?int $budget): AiTriageSuggestion
    {
        return new AiTriageSuggestion(
            suggestedStatus: 'manual_reply',
            confidence: 72,
            reason: 'В тексте есть признаки отклика через форму, бота или комментарии.',
            rateAmount: $budget,
            currency: 'KZT',
            nextAction: 'Откликнуться вручную',
            extracted: ['stack' => $stack],
        );
    }

    private function containsAny(string $text, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($text, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function extractStack(string $text): array
    {
        $known = ['php', 'laravel', 'yii', 'yii2', 'symfony', 'postgresql', 'oracle', 'mysql', 'redis', 'docker', 'react', 'vue', 'typescript'];

        return array_values(array_filter($known, fn (string $tech): bool => str_contains($text, $tech)));
    }

    private function extractBudget(string $text): ?int
    {
        if (! preg_match('/(\d[\d\s]{2,})(?:\s?)(?:₸|тг|тенге|kzt|руб|₽|usd|\$)?/iu', $text, $matches)) {
            return null;
        }

        return (int) preg_replace('/\D+/', '', $matches[1]);
    }

    private function extractCurrency(string $text): string
    {
        if (preg_match('/usd|\$/iu', $text)) {
            return 'USD';
        }

        if (preg_match('/руб|₽/iu', $text)) {
            return 'RUB';
        }

        return 'KZT';
    }

    private function titleFromMessage(TelegramMessage $message): string
    {
        $text = trim((string) $message->text);

        if ($text === '') {
            return 'Telegram: ' . ($message->chat_title ?: 'сообщение');
        }

        return mb_substr(preg_replace('/\s+/', ' ', $text), 0, 80);
    }
}
