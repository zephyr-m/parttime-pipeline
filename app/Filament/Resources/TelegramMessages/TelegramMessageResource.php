<?php

namespace App\Filament\Resources\TelegramMessages;

use App\Filament\Resources\TelegramMessages\Pages\ListTelegramMessages;
use App\Filament\Resources\TelegramMessages\Pages\ViewTelegramMessage;
use App\Filament\Resources\TelegramMessages\Schemas\TelegramMessageInfolist;
use App\Filament\Resources\TelegramMessages\Tables\TelegramMessagesTable;
use App\Models\TelegramMessage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TelegramMessageResource extends Resource
{
    protected static ?string $model = TelegramMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'сообщение Telegram';

    protected static ?string $pluralModelLabel = 'сообщения Telegram';

    protected static ?string $navigationLabel = 'Telegram';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return TelegramMessagesTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TelegramMessageInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTelegramMessages::route('/'),
            'view' => ViewTelegramMessage::route('/{record}'),
        ];
    }
}
