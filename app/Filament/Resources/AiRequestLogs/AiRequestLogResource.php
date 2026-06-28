<?php

namespace App\Filament\Resources\AiRequestLogs;

use App\Filament\Resources\AiRequestLogs\Pages\ListAiRequestLogs;
use App\Filament\Resources\AiRequestLogs\Tables\AiRequestLogsTable;
use App\Models\AiRequestLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AiRequestLogResource extends Resource
{
    protected static ?string $model = AiRequestLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static ?string $modelLabel = 'AI-лог';

    protected static ?string $pluralModelLabel = 'AI-логи';

    protected static ?string $navigationLabel = 'AI-логи';

    protected static string|\UnitEnum|null $navigationGroup = 'AI';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return AiRequestLogsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiRequestLogs::route('/'),
        ];
    }
}
