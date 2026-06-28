<?php

namespace App\Filament\Widgets;

use App\Models\TelegramMessage;
use App\Models\TelegramOutgoingMessage;
use App\Support\TelegramMessageOptions;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TelegramStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Telegram';

    protected ?string $description = 'Что ждёт разбора и отправки';

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $messageCounts = TelegramMessage::query()
            ->selectRaw('triage_status, count(*) as total')
            ->groupBy('triage_status')
            ->pluck('total', 'triage_status')
            ->all();

        $stats = [
            Stat::make('Всего сообщений', array_sum($messageCounts))
                ->description('Собрано из Telegram')
                ->color('info'),
        ];

        foreach (TelegramMessageOptions::triageStatuses() as $status => $label) {
            $count = (int) ($messageCounts[$status] ?? 0);

            if ($count === 0) {
                continue;
            }

            $stats[] = Stat::make($label, $count)
                ->description('Статус разбора')
                ->color(static::messageStatusColor($status));
        }

        $outgoingCounts = TelegramOutgoingMessage::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        foreach ([
            'pending' => ['Ответы в очереди', 'Ждут отправки'],
            'sent' => ['Ответы отправлены', 'Ушло через Telegram'],
            'failed' => ['Ошибки отправки', 'Проверить адресата'],
        ] as $status => [$label, $description]) {
            $count = (int) ($outgoingCounts[$status] ?? 0);

            if ($count === 0) {
                continue;
            }

            $stats[] = Stat::make($label, $count)
                ->description($description)
                ->color(static::outgoingStatusColor($status));
        }

        return $stats;
    }

    private static function messageStatusColor(string $status): string
    {
        return match ($status) {
            'accepted' => 'success',
            'manual_reply', 'later' => 'warning',
            'ignored' => 'gray',
            default => 'info',
        };
    }

    private static function outgoingStatusColor(string $status): string
    {
        return match ($status) {
            'sent' => 'success',
            'failed' => 'danger',
            default => 'warning',
        };
    }
}
