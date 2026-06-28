<?php

namespace App\Filament\Widgets;

use App\Models\Opportunity;
use App\Support\OpportunityOptions;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FunnelStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Воронка';

    protected ?string $description = 'Путь после первого отклика до оффера';

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        return [
            Stat::make('Откликнулся', $this->countStatus('contacted'))
                ->description('Первый контакт')
                ->color('info'),
            Stat::make('Вводные', $this->countStatus('brief_received'))
                ->description('Есть детали задачи')
                ->color('info'),
            Stat::make('Созвон', $this->countStatus('call_scheduled'))
                ->description('Назначен разговор')
                ->color('warning'),
            Stat::make('Предложение', $this->countStatus('proposal_sent'))
                ->description('Отправил условия')
                ->color('warning'),
            Stat::make('Переговоры', $this->countStatus('negotiation'))
                ->description('Обсуждаем')
                ->color('warning'),
            Stat::make('Пробный период', $this->countStatus('active_trial'))
                ->description('Уже проверяют в деле')
                ->color('success'),
            Stat::make('Оффер / взяли', $this->countStatus('won'))
                ->description('Финальный плюс')
                ->color('success'),
            Stat::make('Отвалилось', Opportunity::query()->whereIn('status', OpportunityOptions::negativeStatuses())->count())
                ->description('Негативный исход')
                ->color('danger'),
        ];
    }

    private function countStatus(string $status): int
    {
        return Opportunity::query()->where('status', $status)->count();
    }
}
