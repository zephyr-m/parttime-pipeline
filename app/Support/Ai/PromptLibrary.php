<?php

namespace App\Support\Ai;

class PromptLibrary
{
    public static function telegramTriageSystem(): string
    {
        return static::read('telegram-triage-system.md')
            ?? static::telegramTriageSystemFallback();
    }

    private static function read(string $name): ?string
    {
        $path = base_path('prompts/' . $name);

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $content = file_get_contents($path);

        if (! is_string($content) || trim($content) === '') {
            return null;
        }

        return trim($content);
    }

    private static function telegramTriageSystemFallback(): string
    {
        return <<<'PROMPT'
Ты помощник для разбора Telegram-вакансий на part-time работу PHP/Laravel/backend разработчика.
Верни только валидный JSON без markdown.
Схема: {"suggested_status":"accepted|ignored|later|manual_reply","confidence":0,"reason":"","title":null,"client_name":null,"format":null,"rate_type":null,"rate_amount":null,"currency":null,"urgency":null,"next_action":null,"notes":null,"extracted":{"stack":[],"risks":[],"contact":null,"is_part_time":null}}
Не выдумывай данные. Если не видно, ставь null.
PROMPT;
    }
}
