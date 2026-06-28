<?php

namespace App\Filament\Widgets;

use App\Models\AiRequestLog;
use App\Models\AiTriageRun;
use App\Models\TelegramAiSuggestion;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AiStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'AI';

    protected ?string $description = 'Что ждёт подтверждения и что происходит с разбором';

    protected ?string $pollingInterval = '10s';

    protected function getStats(): array
    {
        return [
            Stat::make('Ждёт подтверждения', TelegramAiSuggestion::query()->where('status', 'pending')->count())
                ->description('AI-предложения в AI-разборе')
                ->color('warning'),
            Stat::make('Задачи в работе', AiTriageRun::query()->whereIn('status', ['queued', 'starting', 'running'])->count())
                ->description('Очередь AI-задач')
                ->color('info'),
            Stat::make('Задачи с ошибками', AiTriageRun::query()->where('status', 'failed')->count())
                ->description('Нужно проверить причину')
                ->color('danger'),
            Stat::make('Ошибки запросов', AiRequestLog::query()->where('status', 'failed')->count())
                ->description('Сырые ошибки в AI-логах')
                ->color('danger'),
        ];
    }
}
