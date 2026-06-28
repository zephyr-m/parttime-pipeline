<?php

namespace App\Filament\Resources\AiModels;

use App\Filament\Resources\AiModels\Pages\ListAiModels;
use App\Filament\Resources\AiModels\Tables\AiModelsTable;
use App\Models\AiModel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AiModelResource extends Resource
{
    protected static ?string $model = AiModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?string $modelLabel = 'AI-модель';

    protected static ?string $pluralModelLabel = 'AI-модели';

    protected static ?string $navigationLabel = 'AI-модели';

    protected static string|\UnitEnum|null $navigationGroup = 'AI';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return AiModelsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiModels::route('/'),
        ];
    }
}
