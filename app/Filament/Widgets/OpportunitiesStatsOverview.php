<?php

namespace App\Filament\Widgets;

use App\Models\Opportunity;
use App\Support\OpportunityOptions;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OpportunitiesStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Возможности';

    protected ?string $description = 'Сколько лидов сейчас в CRM';

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $counts = Opportunity::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $stats = [
            Stat::make('Всего', array_sum($counts))
                ->description('Все лиды')
                ->color('info'),
        ];

        foreach (OpportunityOptions::statuses() as $status => $label) {
            $count = (int) ($counts[$status] ?? 0);

            if ($count === 0) {
                continue;
            }

            $stats[] = Stat::make($label, $count)
                ->description('Статус возможности')
                ->color(static::statusColor($status));
        }

        return $stats;
    }

    private static function statusColor(string $status): string
    {
        return match ($status) {
            'won' => 'success',
            'not_relevant', 'rejected', 'not_fit', 'closed', 'lost' => 'danger',
            'no_response', 'paused' => 'gray',
            'proposal_sent', 'negotiation', 'active_trial' => 'warning',
            default => 'info',
        };
    }
}
