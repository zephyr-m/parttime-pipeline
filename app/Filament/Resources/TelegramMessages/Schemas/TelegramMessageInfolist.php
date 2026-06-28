<?php

namespace App\Filament\Resources\TelegramMessages\Schemas;

use App\Filament\Resources\Opportunities\OpportunityResource;
use App\Models\TelegramAiSuggestion;
use App\Models\TelegramMessage;
use App\Support\TelegramMessageOptions;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TelegramMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('triage_status')
                    ->label('Решение')
                    ->formatStateUsing(fn (string $state): string => TelegramMessageOptions::triageStatuses()[$state] ?? $state)
                    ->badge(),
                TextEntry::make('chat_title')
                    ->label('Паблик'),
                TextEntry::make('chat_username')
                    ->label('Username')
                    ->placeholder('-'),
                TextEntry::make('posted_at')
                    ->label('Опубликовано')
                    ->dateTime(),
                TextEntry::make('message_url')
                    ->label('Ссылка')
                    ->url(fn (?string $state): ?string => $state)
                    ->openUrlInNewTab()
                    ->placeholder('-')
                    ->columnSpanFull(),
                Section::make('Предложение ИИ')
                    ->schema([
                        TextEntry::make('ai_pending_progress')
                            ->label('Осталось проверить')
                            ->state(fn (): string => static::pendingAiProgressHtml())
                            ->html()
                            ->columnSpanFull(),
                        TextEntry::make('ai_suggestion_status')
                            ->label('Предлагает')
                            ->state(fn (TelegramMessage $record): ?string => static::latestSuggestion($record)?->suggested_status)
                            ->formatStateUsing(fn (?string $state): string => $state === null ? '-' : TelegramMessageOptions::triageStatuses()[$state] ?? $state)
                            ->badge()
                            ->color(fn (?string $state): string => match ($state) {
                                'accepted' => 'success',
                                'manual_reply', 'later' => 'warning',
                                'ignored' => 'gray',
                                default => 'info',
                            }),
                        TextEntry::make('ai_suggestion_confidence')
                            ->label('Уверенность')
                            ->state(fn (TelegramMessage $record): ?string => ($suggestion = static::latestSuggestion($record)) === null
                                ? null
                                : $suggestion->confidence . '%')
                            ->placeholder('-'),
                        TextEntry::make('ai_suggestion_review_status')
                            ->label('Статус предложения')
                            ->state(fn (TelegramMessage $record): ?string => static::latestSuggestion($record)?->status)
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'pending' => 'Ждёт решения',
                                'accepted' => 'Принято',
                                'rejected' => 'Отклонено',
                                default => $state ?? '-',
                            })
                            ->badge(),
                        TextEntry::make('ai_suggestion_provider')
                            ->label('Модель')
                            ->state(fn (TelegramMessage $record): ?string => static::latestSuggestion($record)?->provider)
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('ai_suggestion_reason')
                            ->label('Почему')
                            ->state(fn (TelegramMessage $record): ?string => static::latestSuggestion($record)?->reason)
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('ai_suggestion_title')
                            ->label('Название')
                            ->state(fn (TelegramMessage $record): ?string => static::latestSuggestion($record)?->title)
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('ai_suggestion_budget')
                            ->label('Бюджет')
                            ->state(function (TelegramMessage $record): ?string {
                                $suggestion = static::latestSuggestion($record);

                                if ($suggestion?->rate_amount === null) {
                                    return null;
                                }

                                return $suggestion->rate_amount . ' ' . ($suggestion->currency ?? 'KZT');
                            })
                            ->placeholder('-'),
                        TextEntry::make('ai_suggestion_next_action')
                            ->label('Следующее действие')
                            ->state(fn (TelegramMessage $record): ?string => static::latestSuggestion($record)?->next_action)
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->visible(fn (TelegramMessage $record): bool => static::latestSuggestion($record) !== null)
                    ->columnSpanFull(),
                TextEntry::make('text')
                    ->label('Сообщение')
                    ->prose()
                    ->columnSpanFull(),
                TextEntry::make('triage_note')
                    ->label('Заметка по разбору')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('opportunity.title')
                    ->label('Созданная возможность')
                    ->url(fn (TelegramMessage $record): ?string => $record->opportunity_id === null
                        ? null
                        : OpportunityResource::getUrl('view', ['record' => $record->opportunity_id]))
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('outgoingMessages.status')
                    ->label('Исходящие ответы')
                    ->badge()
                    ->placeholder('-')
                    ->columnSpanFull(),
            ]);
    }

    private static function latestSuggestion(TelegramMessage $record): ?TelegramAiSuggestion
    {
        return $record->aiSuggestions()
            ->latest()
            ->first();
    }

    private static function pendingAiProgressHtml(): string
    {
        $pending = TelegramAiSuggestion::query()->where('status', 'pending')->count();
        $percent = max(0, min(100, $pending));

        return '<div style="display:grid; gap:6px;">'
            . '<div style="display:flex; justify-content:space-between; gap:12px; font-size:13px;">'
            . '<span>Осталось: <strong>' . e((string) $pending) . '</strong></span>'
            . '<span>Ориентир: 100</span>'
            . '</div>'
            . '<div style="height:14px; width:100%; border:1px solid #334155; border-radius:999px; overflow:hidden; background:#0f172a;">'
            . '<div style="height:100%; width:' . e((string) $percent) . '%; background:linear-gradient(90deg,#06b6d4,#22c55e); transition:width .25s ease;"></div>'
            . '</div>'
            . '</div>';
    }
}
