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

    protected ?string $heading = 'До скрининга';

    protected ?string $description = 'Простой рабочий буфер до настоящей воронки';

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        return [
            Stat::make('Новые', $this->countStatus('new'))
                ->description('Еще не разобрано')
                ->color('info'),
            Stat::make('Ждут меня', $this->countStatus('waiting_me'))
                ->description('Нужен мой следующий шаг')
                ->color('warning'),
            Stat::make('Резюме отправил', $this->countStatus('resume_sent'))
                ->description('Отклик уже ушел')
                ->color('success'),
            Stat::make('Жду я', $this->countStatus('waiting_them'))
                ->description('Следующий ход на их стороне')
                ->color('gray'),
            Stat::make('Отвалилось', Opportunity::query()->whereIn('status', OpportunityOptions::negativeStatuses())->count())
                ->description('Отказ / не актуально / не подходит')
                ->color('danger'),
        ];
    }

    private function countStatus(string $status): int
    {
        return Opportunity::query()->where('status', $status)->count();
    }
}
