<?php

namespace App\Filament\Resources\Opportunities\Schemas;

use App\Support\OpportunityOptions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class OpportunityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Название / роль')
                    ->required(),
                TextInput::make('client_name')
                    ->label('Клиент / компания'),
                TextInput::make('source')
                    ->label('Источник'),
                Textarea::make('source_url')
                    ->label('Ссылка на источник')
                    ->columnSpanFull(),
                TextInput::make('contact_name')
                    ->label('Контакт'),
                Textarea::make('contact_url')
                    ->label('Ссылка на контакт')
                    ->columnSpanFull(),
                Select::make('format')
                    ->label('Формат')
                    ->options(OpportunityOptions::formats())
                    ->required()
                    ->default('part_time'),
                TextInput::make('hours_per_week')
                    ->label('Часов в неделю')
                    ->numeric(),
                Select::make('rate_type')
                    ->label('Тип ставки')
                    ->options(OpportunityOptions::rateTypes())
                    ->required()
                    ->default('monthly'),
                TextInput::make('rate_amount')
                    ->label('Ставка / бюджет')
                    ->numeric(),
                TextInput::make('currency')
                    ->label('Валюта')
                    ->required()
                    ->default('KZT'),
                TextInput::make('timezone')
                    ->label('Часовой пояс'),
                Select::make('urgency')
                    ->label('Срочность')
                    ->options(OpportunityOptions::urgency())
                    ->required()
                    ->default('normal'),
                Select::make('status')
                    ->label('Статус')
                    ->options(OpportunityOptions::statuses())
                    ->required()
                    ->default('found'),
                TextInput::make('next_action')
                    ->label('Следующее действие'),
                DateTimePicker::make('follow_up_at')
                    ->label('Когда напомнить'),
                Textarea::make('notes')
                    ->label('Заметки')
                    ->columnSpanFull(),
            ]);
    }
}
