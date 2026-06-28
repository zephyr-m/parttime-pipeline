<?php

namespace App\Filament\Resources\TelegramSources;

use App\Filament\Resources\TelegramSources\Pages\CreateTelegramSource;
use App\Filament\Resources\TelegramSources\Pages\EditTelegramSource;
use App\Filament\Resources\TelegramSources\Pages\ListTelegramSources;
use App\Filament\Resources\TelegramSources\Schemas\TelegramSourceForm;
use App\Filament\Resources\TelegramSources\Tables\TelegramSourcesTable;
use App\Models\TelegramSource;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TelegramSourceResource extends Resource
{
    protected static ?string $model = TelegramSource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'канал';

    protected static ?string $pluralModelLabel = 'каналы';

    protected static ?string $navigationLabel = 'Каналы';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return TelegramSourceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TelegramSourcesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTelegramSources::route('/'),
            'create' => CreateTelegramSource::route('/create'),
            'edit' => EditTelegramSource::route('/{record}/edit'),
        ];
    }
}
