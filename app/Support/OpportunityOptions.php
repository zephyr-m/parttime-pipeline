<?php

namespace App\Support;

class OpportunityOptions
{
    public static function formats(): array
    {
        return [
            'part_time' => 'Парт-тайм',
            'full_time' => 'Фулл-тайм',
            'contract' => 'Контракт',
            'freelance' => 'Фриланс',
            'consulting' => 'Консультации',
        ];
    }

    public static function rateTypes(): array
    {
        return [
            'hourly' => 'Почасовая',
            'fixed' => 'Фиксированная',
            'monthly' => 'В месяц',
        ];
    }

    public static function urgency(): array
    {
        return [
            'low' => 'Низкая',
            'normal' => 'Обычная',
            'hot' => 'Горячая',
            'urgent' => 'Срочная',
        ];
    }

    public static function statuses(): array
    {
        return [
            'found' => 'Найдено',
            'contacted' => 'Написал',
            'brief_received' => 'Получил вводные',
            'call_scheduled' => 'Назначен созвон',
            'proposal_sent' => 'Предложение отправлено',
            'negotiation' => 'Переговоры',
            'active_trial' => 'Пробный период',
            'won' => 'Взяли',
            'not_relevant' => 'Не актуально',
            'rejected' => 'Отказ',
            'not_fit' => 'Не подошло',
            'closed' => 'Закрыли вакансию',
            'lost' => 'Потеряно',
            'no_response' => 'Нет ответа',
            'paused' => 'Пауза',
        ];
    }

    public static function events(): array
    {
        return [
            'note' => 'Заметка',
            'contacted' => 'Написал',
            'reply' => 'Ответ',
            'call' => 'Созвон',
            'proposal' => 'Предложение',
            'follow_up' => 'Напоминание',
            'status_change' => 'Смена статуса',
            'won' => 'Взяли',
            'not_relevant' => 'Не актуально',
            'rejected' => 'Отказ',
            'not_fit' => 'Не подошло',
            'closed' => 'Закрыли вакансию',
            'lost' => 'Потеряно',
        ];
    }

    public static function negativeStatuses(): array
    {
        return [
            'not_relevant',
            'rejected',
            'not_fit',
            'closed',
            'lost',
            'no_response',
        ];
    }
}
