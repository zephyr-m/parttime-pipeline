<?php

namespace App\Filament\Resources\AiTriageRuns\Tables;

use App\Models\AiTriageRun;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class AiTriageRunsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'queued' => 'В очереди',
                        'starting' => 'Запускается',
                        'running' => 'В работе',
                        'success' => 'Готово',
                        'failed' => 'Есть ошибки',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'failed' => 'danger',
                        'running', 'starting' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('progress')
                    ->label('Прогресс')
                    ->state(fn (AiTriageRun $record): string => $record->processed . ' / ' . $record->total),
                TextColumn::make('created')
                    ->label('Создано')
                    ->sortable(),
                TextColumn::make('failed')
                    ->label('Ошибки')
                    ->sortable(),
                TextColumn::make('model')
                    ->label('Модель')
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('currentTelegramMessage.text')
                    ->label('Сейчас')
                    ->limit(80)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('last_error')
                    ->label('Последняя ошибка')
                    ->limit(80)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('started_at')
                    ->label('Старт')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('finished_at')
                    ->label('Финиш')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'queued' => 'В очереди',
                        'starting' => 'Запускается',
                        'running' => 'В работе',
                        'success' => 'Готово',
                        'failed' => 'Есть ошибки',
                    ]),
            ])
            ->recordActions([
                Action::make('show_error')
                    ->label('Ошибка')
                    ->visible(fn (AiTriageRun $record): bool => filled($record->last_error))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрыть')
                    ->modalContent(fn (AiTriageRun $record): HtmlString => new HtmlString(
                        '<pre style="white-space: pre-wrap; word-break: break-word;">' . e($record->last_error) . '</pre>'
                    )),
            ]);
    }
}
