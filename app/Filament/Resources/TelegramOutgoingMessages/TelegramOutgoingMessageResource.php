<?php

namespace App\Filament\Resources\TelegramOutgoingMessages;

use App\Filament\Resources\TelegramOutgoingMessages\Pages\ListTelegramOutgoingMessages;
use App\Filament\Resources\TelegramOutgoingMessages\Tables\TelegramOutgoingMessagesTable;
use App\Models\TelegramOutgoingMessage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TelegramOutgoingMessageResource extends Resource
{
    protected static ?string $model = TelegramOutgoingMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?string $modelLabel = 'исходящий ответ';

    protected static ?string $pluralModelLabel = 'исходящие ответы';

    protected static ?string $navigationLabel = 'Исходящие ответы';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return TelegramOutgoingMessagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTelegramOutgoingMessages::route('/'),
        ];
    }
}
