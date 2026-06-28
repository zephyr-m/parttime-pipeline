<?php

namespace App\Filament\Resources\Opportunities\Schemas;

use App\Models\Opportunity;
use App\Models\TelegramOutgoingMessage;
use App\Support\OpportunityOptions;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OpportunityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('title')
                    ->label('Название / роль')
                    ->columnSpanFull(),
                TextEntry::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::statuses()[$state] ?? $state)
                    ->badge(),
                TextEntry::make('urgency')
                    ->label('Срочность')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::urgency()[$state] ?? $state)
                    ->badge(),
                TextEntry::make('client_name')
                    ->label('Клиент / компания')
                    ->placeholder('-'),
                TextEntry::make('source')
                    ->label('Источник')
                    ->placeholder('-'),
                TextEntry::make('source_url')
                    ->label('Ссылка на источник')
                    ->url(fn (?string $state): ?string => $state)
                    ->openUrlInNewTab()
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('contact_name')
                    ->label('Контакт')
                    ->placeholder('-'),
                TextEntry::make('contact_url')
                    ->label('Ссылка на контакт')
                    ->url(fn (?string $state): ?string => $state)
                    ->openUrlInNewTab()
                    ->placeholder('-'),
                TextEntry::make('format')
                    ->label('Формат')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::formats()[$state] ?? $state),
                TextEntry::make('hours_per_week')
                    ->label('Часов в неделю')
                    ->placeholder('-'),
                TextEntry::make('rate_amount')
                    ->label('Ставка / бюджет')
                    ->money(fn ($record): string => $record->currency)
                    ->placeholder('-'),
                TextEntry::make('rate_type')
                    ->label('Тип ставки')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::rateTypes()[$state] ?? $state),
                TextEntry::make('next_action')
                    ->label('Следующее действие')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('follow_up_at')
                    ->label('Когда напомнить')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('notes')
                    ->label('Заметки')
                    ->prose()
                    ->placeholder('-')
                    ->columnSpanFull(),
                Section::make('Ответы Telegram')
                    ->schema([
                        RepeatableEntry::make('telegram_outgoing_messages')
                            ->label('Ответы Telegram')
                            ->hiddenLabel()
                            ->state(fn (Opportunity $record) => TelegramOutgoingMessage::query()
                                ->whereHas('sourceMessage', fn ($query) => $query->where('opportunity_id', $record->id))
                                ->latest()
                                ->get())
                            ->placeholder('Пока нет подготовленных ответов')
                            ->table([
                                TableColumn::make('Статус'),
                                TableColumn::make('Куда'),
                                TableColumn::make('Текст'),
                                TableColumn::make('Ошибка'),
                                TableColumn::make('Отправлено'),
                                TableColumn::make('Создано'),
                            ])
                            ->schema([
                                TextEntry::make('status')
                                    ->label('Статус')
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'pending' => 'В очереди',
                                        'sent' => 'Отправлено',
                                        'failed' => 'Ошибка',
                                        default => $state,
                                    })
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'sent' => 'success',
                                        'failed' => 'danger',
                                        default => 'warning',
                                    }),
                                TextEntry::make('target_address')
                                    ->label('Куда')
                                    ->placeholder('-'),
                                TextEntry::make('body')
                                    ->label('Текст')
                                    ->limit(120)
                                    ->placeholder('-'),
                                TextEntry::make('error')
                                    ->label('Ошибка')
                                    ->limit(80)
                                    ->placeholder('-'),
                                TextEntry::make('sent_at')
                                    ->label('Отправлено')
                                    ->dateTime()
                                    ->placeholder('-'),
                                TextEntry::make('created_at')
                                    ->label('Создано')
                                    ->dateTime(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
