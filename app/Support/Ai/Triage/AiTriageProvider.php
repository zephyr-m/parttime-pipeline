<?php

namespace App\Support\Ai\Triage;

use App\Models\TelegramMessage;

interface AiTriageProvider
{
    public function name(): string;

    public function suggest(TelegramMessage $message): AiTriageSuggestion;
}
