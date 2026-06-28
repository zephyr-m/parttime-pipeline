<?php

namespace App\Filament\Resources\AiTriageRuns;

use App\Filament\Resources\AiTriageRuns\Pages\ListAiTriageRuns;
use App\Filament\Resources\AiTriageRuns\Tables\AiTriageRunsTable;
use App\Models\AiTriageRun;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AiTriageRunResource extends Resource
{
    protected static ?string $model = AiTriageRun::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $modelLabel = 'AI-задача';

    protected static ?string $pluralModelLabel = 'AI-задачи';

    protected static ?string $navigationLabel = 'AI-задачи';

    protected static string|\UnitEnum|null $navigationGroup = 'AI';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return AiTriageRunsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiTriageRuns::route('/'),
        ];
    }
}
