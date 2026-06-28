<?php

namespace App\Filament\Resources\TelegramOutgoingMessages\Tables;

use App\Filament\Resources\TelegramMessages\TelegramMessageResource;
use App\Models\TelegramOutgoingMessage;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class TelegramOutgoingMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => static::statusLabels()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('target_address')
                    ->label('Куда')
                    ->state(fn (TelegramOutgoingMessage $record): string => static::target($record))
                    ->searchable(['target_address', 'target_chat_username'])
                    ->copyable(),
                TextColumn::make('sourceMessage.chat_title')
                    ->label('Паблик')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('body')
                    ->label('Текст')
                    ->limit(120)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('sent_at')
                    ->label('Отправлено')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('error')
                    ->label('Ошибка')
                    ->limit(80)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('pending')
                    ->label('Ждёт отправки')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'pending'))
                    ->toggle(),
                Filter::make('sent')
                    ->label('Отправлено')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'sent'))
                    ->toggle(),
                Filter::make('failed')
                    ->label('Ошибки')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'failed'))
                    ->toggle(),
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(static::statusLabels()),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('show_body')
                    ->label('Текст')
                    ->modalHeading('Текст ответа')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрыть')
                    ->modalContent(fn (TelegramOutgoingMessage $record): HtmlString => new HtmlString(
                        '<pre style="white-space: pre-wrap; word-break: break-word;">' . e($record->body) . '</pre>'
                    )),
                Action::make('source')
                    ->label('Исходник')
                    ->visible(fn (TelegramOutgoingMessage $record): bool => $record->telegram_message_id !== null)
                    ->url(fn (TelegramOutgoingMessage $record): string => TelegramMessageResource::getUrl('view', ['record' => $record->telegram_message_id])),
                Action::make('retry')
                    ->label('Повторить')
                    ->color('warning')
                    ->visible(fn (TelegramOutgoingMessage $record): bool => $record->status === 'failed')
                    ->requiresConfirmation()
                    ->action(fn (TelegramOutgoingMessage $record): bool => $record->update([
                        'status' => 'pending',
                        'error' => null,
                    ])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->paginated([10, 25, 50]);
    }

    private static function target(TelegramOutgoingMessage $record): string
    {
        if (filled($record->target_address)) {
            return $record->target_address;
        }

        if (filled($record->target_chat_username)) {
            return '@' . $record->target_chat_username;
        }

        return (string) $record->target_chat_id;
    }

    private static function statusLabels(): array
    {
        return [
            'pending' => 'Ждёт отправки',
            'sent' => 'Отправлено',
            'failed' => 'Ошибка',
        ];
    }
}
