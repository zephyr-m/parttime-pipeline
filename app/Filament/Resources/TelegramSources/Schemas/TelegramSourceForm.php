<?php

namespace App\Filament\Resources\TelegramSources\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TelegramSourceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Название')
                    ->required(),
                TextInput::make('source')
                    ->label('Источник')
                    ->helperText('@username, username, ссылка t.me или id')
                    ->required()
                    ->unique(ignoreRecord: true),
                Toggle::make('is_enabled')
                    ->label('Импорт включён')
                    ->default(true),
                TextInput::make('import_limit')
                    ->label('Сообщений за запуск')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(500)
                    ->placeholder('По умолчанию из .env'),
                TextInput::make('username')
                    ->label('Username')
                    ->disabled(),
                TextInput::make('chat_id')
                    ->label('Chat ID')
                    ->disabled(),
                Textarea::make('notes')
                    ->label('Заметки')
                    ->columnSpanFull(),
                Textarea::make('last_error')
                    ->label('Последняя ошибка')
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }
}
