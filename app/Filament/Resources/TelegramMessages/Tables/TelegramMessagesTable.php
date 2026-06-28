<?php

namespace App\Filament\Resources\TelegramMessages\Tables;

use App\Models\TelegramMessage;
use App\Support\TelegramMessageOptions;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TelegramMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('chat_title')
                    ->label('Паблик')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('triage_status')
                    ->label('Решение')
                    ->formatStateUsing(fn (string $state): string => TelegramMessageOptions::triageStatuses()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'accepted' => 'success',
                        'manual_reply' => 'warning',
                        'later' => 'warning',
                        'ignored' => 'gray',
                        default => 'info',
                    })
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('chat_username')
                    ->label('Username')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('text')
                    ->label('Текст')
                    ->limit(120)
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('author_name')
                    ->label('Автор')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('posted_at')
                    ->label('Опубликовано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('collected_at')
                    ->label('Собрано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('posted_at', 'desc')
            ->columnToggleFormColumns(2)
            ->filters([
                Filter::make('new')
                    ->label('Новые')
                    ->query(fn (Builder $query): Builder => $query->where('triage_status', 'new'))
                    ->toggle(),
                Filter::make('accepted')
                    ->label('В работе')
                    ->query(fn (Builder $query): Builder => $query->where('triage_status', 'accepted'))
                    ->toggle(),
                Filter::make('manual_reply')
                    ->label('Ручной отклик')
                    ->query(fn (Builder $query): Builder => $query->where('triage_status', 'manual_reply'))
                    ->toggle(),
                Filter::make('later')
                    ->label('Позже')
                    ->query(fn (Builder $query): Builder => $query->where('triage_status', 'later'))
                    ->toggle(),
                Filter::make('ignored')
                    ->label('Пропуск')
                    ->query(fn (Builder $query): Builder => $query->where('triage_status', 'ignored'))
                    ->toggle(),
                SelectFilter::make('triage_status')
                    ->label('Решение')
                    ->options(TelegramMessageOptions::triageStatuses()),
                SelectFilter::make('chat_username')
                    ->label('Паблик')
                    ->options(fn (): array => TelegramMessage::query()
                        ->whereNotNull('chat_username')
                        ->orderBy('chat_username')
                        ->pluck('chat_username', 'chat_username')
                        ->all()),
            ])
            ->deferFilters(false)
            ->persistFiltersInSession()
            ->recordActions([
                ViewAction::make()
                    ->label('Смотреть'),
                Action::make('open')
                    ->label('Открыть')
                    ->url(fn (TelegramMessage $record): ?string => $record->message_url)
                    ->openUrlInNewTab()
                    ->visible(fn (TelegramMessage $record): bool => filled($record->message_url)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('set_triage_status')
                        ->label('Сменить статус')
                        ->schema([
                            Select::make('triage_status')
                                ->label('Новый статус')
                                ->options(TelegramMessageOptions::triageStatuses())
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            static::setTriageStatus($records, $data['triage_status']);
                        }),
                    BulkAction::make('mark_ignored')
                        ->label('Пропуск')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            static::setTriageStatus($records, 'ignored');
                        }),
                    BulkAction::make('mark_later')
                        ->label('Позже')
                        ->color('warning')
                        ->action(function (Collection $records): void {
                            static::setTriageStatus($records, 'later');
                        }),
                    BulkAction::make('mark_manual_reply')
                        ->label('Ручной отклик')
                        ->color('warning')
                        ->action(function (Collection $records): void {
                            static::setTriageStatus($records, 'manual_reply');
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function setTriageStatus(Collection $records, string $status): void
    {
        $records->each(fn (TelegramMessage $record): bool => $record->update([
            'triage_status' => $status,
            'triaged_at' => now(),
        ]));

        Notification::make()
            ->title('Статус обновлён')
            ->body('Обновлено сообщений: ' . $records->count())
            ->success()
            ->send();
    }
}
