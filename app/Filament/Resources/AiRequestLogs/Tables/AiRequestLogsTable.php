<?php

namespace App\Filament\Resources\AiRequestLogs\Tables;

use App\Filament\Resources\TelegramMessages\TelegramMessageResource;
use App\Models\AiRequestLog;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class AiRequestLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'success' => 'Успешно',
                        'failed' => 'Ошибка',
                        'running' => 'Выполняется',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'failed' => 'danger',
                        'running' => 'warning',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('provider')
                    ->label('Провайдер')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('model')
                    ->label('Модель')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('http_status')
                    ->label('HTTP')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('duration_ms')
                    ->label('Время')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '-' : round($state / 1000, 1) . ' сек')
                    ->toggleable(),
                TextColumn::make('telegramMessage.chat_title')
                    ->label('Паблик')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('telegramMessage.text')
                    ->label('Сообщение')
                    ->limit(100)
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('error')
                    ->label('Ошибка')
                    ->limit(80)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('started_at')
                    ->label('Запущено')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('started_at', 'desc')
            ->columnToggleFormColumns(2)
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'success' => 'Успешно',
                        'failed' => 'Ошибка',
                        'running' => 'Выполняется',
                    ]),
                SelectFilter::make('provider')
                    ->label('Провайдер')
                    ->options(fn (): array => AiRequestLog::query()
                        ->orderBy('provider')
                        ->pluck('provider', 'provider')
                        ->all()),
            ])
            ->recordActions([
                Action::make('show_chat')
                    ->label('Чат')
                    ->modalHeading(fn (AiRequestLog $record): string => 'AI-лог #' . $record->id)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрыть')
                    ->modalWidth('7xl')
                    ->modalContent(fn (AiRequestLog $record): HtmlString => new HtmlString(static::renderChat($record))),
                Action::make('open_message')
                    ->label('Сообщение')
                    ->url(fn (AiRequestLog $record): ?string => $record->telegram_message_id === null
                        ? null
                        : TelegramMessageResource::getUrl('view', ['record' => $record->telegram_message_id]))
                    ->visible(fn (AiRequestLog $record): bool => $record->telegram_message_id !== null),
            ]);
    }

    private static function renderChat(AiRequestLog $record): string
    {
        return '<div style="display:grid; gap:16px;">'
            . static::block('Request', static::json($record->request_payload))
            . static::block('Raw response', $record->response_body ?: '-')
            . static::block('Parsed payload', static::json($record->parsed_payload))
            . static::block('Error', $record->error ?: '-')
            . '</div>';
    }

    private static function block(string $title, string $content): string
    {
        return '<section>'
            . '<h3 style="font-weight:700; margin-bottom:6px;">' . e($title) . '</h3>'
            . '<pre style="white-space: pre-wrap; word-break: break-word; font-size:12px; line-height:1.5; padding:12px; border:1px solid #334155; border-radius:8px; max-height:360px; overflow:auto;">'
            . e($content)
            . '</pre>'
            . '</section>';
    }

    private static function json(mixed $value): string
    {
        if ($value === null) {
            return '-';
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '-';
    }
}
