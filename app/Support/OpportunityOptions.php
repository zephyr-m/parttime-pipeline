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
            'new' => 'Новая',
            'waiting_me' => 'Ждут меня',
            'resume_sent' => 'Резюме отправил',
            'waiting_them' => 'Жду я',
            'rejected' => 'Отказ',
            'not_relevant' => 'Не актуально',
            'not_fit' => 'Не подходит',
        ];
    }

    public static function events(): array
    {
        return [
            'note' => 'Заметка',
            'contacted' => 'Контакт',
            'reply' => 'Ответ',
            'screening' => 'Скрининг',
            'follow_up' => 'Напоминание',
            'status_change' => 'Смена статуса',
        ];
    }

    public static function negativeStatuses(): array
    {
        return [
            'rejected',
            'not_relevant',
            'not_fit',
        ];
    }
}
