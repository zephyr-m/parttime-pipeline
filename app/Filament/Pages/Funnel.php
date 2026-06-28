<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\FunnelStatsOverview;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Funnel extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Воронка';

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected static ?string $title = 'Воронка';

    protected static ?string $slug = 'funnel';

    protected static ?int $navigationSort = 11;

    protected function getHeaderWidgets(): array
    {
        return [
            FunnelStatsOverview::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
