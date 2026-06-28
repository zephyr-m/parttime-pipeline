<?php

namespace App\Filament\Resources\TelegramAiSuggestions;

use App\Filament\Resources\TelegramAiSuggestions\Pages\ListTelegramAiSuggestions;
use App\Filament\Resources\TelegramAiSuggestions\Tables\TelegramAiSuggestionsTable;
use App\Models\TelegramAiSuggestion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TelegramAiSuggestionResource extends Resource
{
    protected static ?string $model = TelegramAiSuggestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $modelLabel = 'AI-предложение';

    protected static ?string $pluralModelLabel = 'AI-разбор';

    protected static ?string $navigationLabel = 'AI-разбор';

    protected static string|\UnitEnum|null $navigationGroup = 'AI';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return TelegramAiSuggestionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTelegramAiSuggestions::route('/'),
        ];
    }
}
