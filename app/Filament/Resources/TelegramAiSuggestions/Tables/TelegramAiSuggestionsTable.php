<?php

namespace App\Filament\Resources\TelegramAiSuggestions\Tables;

use App\Filament\Resources\TelegramMessages\TelegramMessageResource;
use App\Models\TelegramAiSuggestion;
use App\Support\Ai\Triage\AiSuggestionReviewer;
use App\Support\TelegramMessageOptions;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TelegramAiSuggestionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label('Решение')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Ждёт решения',
                        'accepted' => 'Принято',
                        'rejected' => 'Отклонено',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'accepted' => 'success',
                        'rejected' => 'gray',
                        default => 'warning',
                    })
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('suggested_status')
                    ->label('ИИ предлагает')
                    ->formatStateUsing(fn (string $state): string => TelegramMessageOptions::triageStatuses()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'accepted' => 'success',
                        'manual_reply', 'later' => 'warning',
                        'ignored' => 'gray',
                        default => 'info',
                    })
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('confidence')
                    ->label('Уверенность')
                    ->suffix('%')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('telegramMessage.triage_status')
                    ->label('Факт')
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '-' : TelegramMessageOptions::triageStatuses()[$state] ?? $state)
                    ->badge()
                    ->toggleable(),
                TextColumn::make('reason')
                    ->label('Почему')
                    ->limit(80)
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('title')
                    ->label('Название')
                    ->limit(80)
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('telegramMessage.text')
                    ->label('Сообщение')
                    ->limit(140)
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('telegramMessage.chat_title')
                    ->label('Паблик')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('reviewed_at')
                    ->label('Проверено')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->columnToggleFormColumns(2)
            ->filters([
                Filter::make('pending')
                    ->label('Ждёт решения')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'pending'))
                    ->toggle(),
                SelectFilter::make('status')
                    ->label('Решение')
                    ->options([
                        'pending' => 'Ждёт решения',
                        'accepted' => 'Принято',
                        'rejected' => 'Отклонено',
                    ]),
                SelectFilter::make('suggested_status')
                    ->label('ИИ предлагает')
                    ->options(TelegramMessageOptions::triageStatuses()),
            ])
            ->deferFilters(false)
            ->persistFiltersInSession()
            ->recordActions([
                Action::make('open_message')
                    ->label('Сообщение')
                    ->url(fn (TelegramAiSuggestion $record): string => TelegramMessageResource::getUrl('view', [
                        'record' => $record->telegram_message_id,
                    ])),
                Action::make('accept')
                    ->label('Принять')
                    ->color('success')
                    ->visible(fn (TelegramAiSuggestion $record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->action(function (TelegramAiSuggestion $record): void {
                        static::accept($record);
                    }),
                Action::make('reject')
                    ->label('Отклонить')
                    ->color('gray')
                    ->visible(fn (TelegramAiSuggestion $record): bool => $record->status === 'pending')
                    ->action(function (TelegramAiSuggestion $record): void {
                        static::reject($record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('accept_selected')
                        ->label('Принять выбранные')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(fn (TelegramAiSuggestion $record) => AiSuggestionReviewer::accept($record));

                            Notification::make()
                                ->title('AI-предложения приняты')
                                ->body('Обработано: ' . $records->count())
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('reject_selected')
                        ->label('Отклонить выбранные')
                        ->color('gray')
                        ->action(function (Collection $records): void {
                            $records->each(fn (TelegramAiSuggestion $record) => AiSuggestionReviewer::reject($record));

                            Notification::make()
                                ->title('AI-предложения отклонены')
                                ->body('Обработано: ' . $records->count())
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }

    private static function accept(TelegramAiSuggestion $record): void
    {
        AiSuggestionReviewer::accept($record);

        Notification::make()
            ->title('AI-предложение принято')
            ->success()
            ->send();
    }

    private static function reject(TelegramAiSuggestion $record): void
    {
        AiSuggestionReviewer::reject($record);

        Notification::make()
            ->title('AI-предложение отклонено')
            ->success()
            ->send();
    }
}
