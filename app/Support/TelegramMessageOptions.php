<?php

namespace App\Support;

class TelegramMessageOptions
{
    public static function triageStatuses(): array
    {
        return [
            'new' => 'Новое',
            'accepted' => 'В работе',
            'manual_reply' => 'Требует ручного отклика',
            'later' => 'Позже',
            'ignored' => 'Пропуск',
        ];
    }
}
