<?php

namespace App\Filament\Resources\TelegramMessages\Pages;

use App\Filament\Resources\Opportunities\OpportunityResource;
use App\Filament\Resources\TelegramAiSuggestions\TelegramAiSuggestionResource;
use App\Filament\Resources\TelegramMessages\TelegramMessageResource;
use App\Models\Opportunity;
use App\Models\TelegramAiSuggestion;
use App\Models\TelegramMessage;
use App\Models\TelegramOutgoingMessage;
use App\Support\Ai\Triage\AiSuggestionReviewer;
use App\Support\Ai\Triage\AiTriageService;
use App\Support\OpportunityOptions;
use App\Support\TelegramMessageOptions;
use App\Support\Workflow\Workflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Builder;

class ViewTelegramMessage extends ViewRecord
{
    protected static string $resource = TelegramMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('next')
                ->label('Дальше')
                ->color('gray')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'next'))
                ->url(fn (TelegramMessage $record): string => static::nextNewMessageUrl($record)),
            Action::make('ai_suggest')
                ->label('Разобрать ИИ')
                ->color('warning')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'ai_suggest'))
                ->action(function (TelegramMessage $record): void {
                    app(AiTriageService::class)->suggest($record);

                    Notification::make()
                        ->title('ИИ-предложение создано')
                        ->success()
                        ->send();
                }),
            Action::make('accept_ai_suggestion')
                ->label('Принять ИИ')
                ->color('success')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'accept_ai_suggestion'))
                ->requiresConfirmation()
                ->action(function (TelegramMessage $record): void {
                    $suggestion = static::latestPendingSuggestion($record);

                    if ($suggestion === null) {
                        return;
                    }

                    AiSuggestionReviewer::accept($suggestion);

                    Notification::make()
                        ->title('ИИ-предложение принято')
                        ->success()
                        ->send();
                })
                ->successRedirectUrl(fn (TelegramMessage $record): string => static::nextPendingAiSuggestionUrl($record)),
            Action::make('reject_ai_suggestion')
                ->label('Отклонить ИИ')
                ->color('gray')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'reject_ai_suggestion'))
                ->schema([
                    Select::make('triage_status')
                        ->label('Правильный статус')
                        ->options([
                            'later' => 'Позже',
                            'manual_reply' => 'Ручной отклик',
                            'ignored' => 'Пропуск',
                        ])
                        ->required(),
                    Textarea::make('triage_note')
                        ->label('Почему не согласен с ИИ?')
                        ->columnSpanFull(),
                ])
                ->action(function (TelegramMessage $record, array $data): void {
                    $suggestion = static::latestPendingSuggestion($record);

                    if ($suggestion !== null) {
                        AiSuggestionReviewer::reject($suggestion);
                    }

                    $record->update([
                        'triage_status' => $data['triage_status'],
                        'triage_note' => $data['triage_note'] ?? null,
                        'triaged_at' => now(),
                    ]);

                    Notification::make()
                        ->title('ИИ-предложение отклонено')
                        ->body('Выбран новый статус: ' . (TelegramMessageOptions::triageStatuses()[$data['triage_status']] ?? $data['triage_status']))
                        ->success()
                        ->send();
                })
                ->successRedirectUrl(fn (TelegramMessage $record): string => static::nextPendingAiSuggestionUrl($record)),
            Action::make('reply')
                ->label('Ответить')
                ->color('info')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'reply'))
                ->schema([
                    TextInput::make('target_address')
                        ->label('Куда отправить')
                        ->required()
                        ->default(fn (TelegramMessage $record): string => static::defaultTargetAddress($record))
                        ->helperText('@username, https://t.me/username или id. Если оставить исходный чат, ответ уйдёт reply на сообщение.')
                        ->columnSpanFull(),
                    Textarea::make('body')
                        ->label('Текст ответа')
                        ->required()
                        ->rows(8)
                        ->columnSpanFull(),
                ])
                ->action(function (TelegramMessage $record, array $data): void {
                    $targetAddress = static::normalizeTargetAddress($data['target_address']);
                    $defaultTargetAddress = static::defaultTargetAddress($record);

                    TelegramOutgoingMessage::query()->create([
                        'telegram_message_id' => $record->id,
                        'target_chat_id' => $record->chat_id,
                        'target_chat_username' => $record->chat_username,
                        'target_address' => $targetAddress,
                        'reply_to_message_id' => $targetAddress === $defaultTargetAddress ? $record->message_id : null,
                        'body' => $data['body'],
                        'status' => 'pending',
                    ]);

                    Notification::make()
                        ->title('Ответ поставлен в очередь')
                        ->body('Отправка выполнится командой just telegram-send-pending.')
                        ->success()
                        ->send();
                }),
            Action::make('open_opportunity')
                ->label('Открыть возможность')
                ->color('success')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'open_opportunity') && $record->opportunity_id !== null)
                ->url(fn (TelegramMessage $record): string => OpportunityResource::getUrl('view', ['record' => $record->opportunity_id])),
            Action::make('create_opportunity')
                ->label(fn (TelegramMessage $record): string => $record->triage_status === 'accepted' ? 'Сделать возможность' : 'В работу')
                ->color('success')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'create_opportunity') && $record->opportunity_id === null)
                ->schema([
                    TextInput::make('title')
                        ->label('Название / роль')
                        ->required()
                        ->default(fn (TelegramMessage $record): string => static::defaultTitle($record)),
                    TextInput::make('client_name')
                        ->label('Клиент / компания'),
                    Select::make('format')
                        ->label('Формат')
                        ->options(OpportunityOptions::formats())
                        ->required()
                        ->default('part_time'),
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
                    Select::make('urgency')
                        ->label('Срочность')
                        ->options(OpportunityOptions::urgency())
                        ->required()
                        ->default('normal'),
                    TextInput::make('next_action')
                        ->label('Следующее действие')
                        ->default('Ответить в Telegram'),
                    Textarea::make('notes')
                        ->label('Заметки')
                        ->default(fn (TelegramMessage $record): string => $record->text ?? '')
                        ->columnSpanFull(),
                ])
                ->action(function (TelegramMessage $record, array $data): void {
                    static::rejectPendingSuggestion($record);

                    $opportunity = Opportunity::query()->create([
                        ...$data,
                        'source' => $record->chat_title ?: $record->chat_username ?: 'Telegram',
                        'source_url' => $record->message_url,
                        'contact_name' => $record->author_name,
                        'contact_url' => $record->message_url,
                        'status' => 'new',
                    ]);

                    $record->update([
                        'triage_status' => 'accepted',
                        'opportunity_id' => $opportunity->id,
                        'triaged_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Возможность создана')
                        ->success()
                        ->send();
                }),
            Action::make('later')
                ->label('Позже')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'later'))
                ->schema([
                    Textarea::make('triage_note')
                        ->label('Почему позже?')
                        ->columnSpanFull(),
                ])
                ->action(fn (TelegramMessage $record, array $data): bool => $record->update([
                    ...static::rejectPendingSuggestionAndReturn($record),
                    'triage_status' => 'later',
                    'triage_note' => $data['triage_note'] ?? null,
                    'triaged_at' => now(),
                ])),
            Action::make('manual_reply')
                ->label('Ручной отклик')
                ->color('warning')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'manual_reply'))
                ->schema([
                    Textarea::make('triage_note')
                        ->label('Что сделать руками?')
                        ->default('Отклик через бота/форму внутри Telegram')
                        ->columnSpanFull(),
                ])
                ->action(fn (TelegramMessage $record, array $data): bool => $record->update([
                    ...static::rejectPendingSuggestionAndReturn($record),
                    'triage_status' => 'manual_reply',
                    'triage_note' => $data['triage_note'] ?? 'Отклик через бота/форму внутри Telegram',
                    'triaged_at' => now(),
                ])),
            Action::make('ignore')
                ->label('Пропуск')
                ->color('gray')
                ->visible(fn (TelegramMessage $record): bool => static::allows($record, 'ignore'))
                ->requiresConfirmation()
                ->action(function (TelegramMessage $record): bool {
                    static::rejectPendingSuggestion($record);

                    return $record->update([
                        'triage_status' => 'ignored',
                        'triaged_at' => now(),
                    ]);
                })
                ->successRedirectUrl(fn (TelegramMessage $record): string => static::nextNewMessageUrl($record)),
        ];
    }

    private static function defaultTitle(TelegramMessage $record): string
    {
        $text = trim((string) $record->text);

        if ($text === '') {
            return 'Telegram: ' . ($record->chat_title ?: 'сообщение');
        }

        return mb_substr(preg_replace('/\s+/', ' ', $text), 0, 80);
    }

    private static function defaultTargetAddress(TelegramMessage $record): string
    {
        if (filled($record->chat_username)) {
            return '@' . $record->chat_username;
        }

        return (string) $record->chat_id;
    }

    private static function normalizeTargetAddress(string $targetAddress): string
    {
        $targetAddress = trim($targetAddress);
        $targetAddress = preg_replace('#^https?://t\.me/#', '@', $targetAddress);
        $targetAddress = preg_replace('#^t\.me/#', '@', $targetAddress);

        if (str_starts_with($targetAddress, '@')) {
            return $targetAddress;
        }

        if (preg_match('/^-?\d+$/', $targetAddress)) {
            return $targetAddress;
        }

        return '@' . ltrim($targetAddress, '@');
    }

    private static function nextNewMessageUrl(TelegramMessage $record): string
    {
        $next = static::nextNewMessage($record)
            ?? TelegramMessage::query()
                ->where('triage_status', 'new')
                ->orderByDesc('posted_at')
                ->orderByDesc('id')
                ->first();

        if ($next === null) {
            return TelegramMessageResource::getUrl('index');
        }

        return TelegramMessageResource::getUrl('view', ['record' => $next]);
    }

    private static function nextNewMessage(TelegramMessage $record): ?TelegramMessage
    {
        if ($record->posted_at === null) {
            return TelegramMessage::query()
                ->where('triage_status', 'new')
                ->where('id', '<', $record->id)
                ->orderByDesc('id')
                ->first();
        }

        return TelegramMessage::query()
            ->where('triage_status', 'new')
            ->where(function (Builder $query) use ($record): void {
                $query
                    ->where('posted_at', '<', $record->posted_at)
                    ->orWhere(function (Builder $query) use ($record): void {
                        $query
                            ->where('posted_at', $record->posted_at)
                            ->where('id', '<', $record->id);
                    });
            })
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->first();
    }

    private static function nextPendingAiSuggestionUrl(TelegramMessage $record): string
    {
        $nextSuggestion = TelegramAiSuggestion::query()
            ->where('status', 'pending')
            ->where('telegram_message_id', '!=', $record->id)
            ->latest()
            ->first();

        if ($nextSuggestion === null) {
            return TelegramAiSuggestionResource::getUrl('index');
        }

        return TelegramMessageResource::getUrl('view', ['record' => $nextSuggestion->telegram_message_id]);
    }

    private static function latestPendingSuggestion(TelegramMessage $record): ?TelegramAiSuggestion
    {
        return $record->aiSuggestions()
            ->where('status', 'pending')
            ->latest()
            ->first();
    }

    private static function rejectPendingSuggestion(TelegramMessage $record): void
    {
        $suggestion = static::latestPendingSuggestion($record);

        if ($suggestion !== null) {
            AiSuggestionReviewer::reject($suggestion);
        }
    }

    private static function rejectPendingSuggestionAndReturn(TelegramMessage $record): array
    {
        static::rejectPendingSuggestion($record);

        return [];
    }

    private static function allows(TelegramMessage $record, string $action): bool
    {
        return Workflow::allows('telegram_message', $record, $action, static::activeOverlays($record));
    }

    private static function activeOverlays(TelegramMessage $record): array
    {
        return static::latestPendingSuggestion($record) === null
            ? []
            : ['pending_ai_suggestion'];
    }
}
