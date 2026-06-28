<?php

namespace App\Filament\Resources\Opportunities\Pages;

use App\Filament\Resources\Opportunities\OpportunityResource;
use App\Models\Opportunity;
use App\Models\TelegramMessage;
use App\Models\TelegramOutgoingMessage;
use App\Support\OpportunityOptions;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Schema;

class ViewOpportunity extends ViewRecord
{
    protected static string $resource = OpportunityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reply')
                ->label('Ответить')
                ->color('info')
                ->visible(fn (): bool => $this->sourceTelegramMessage() !== null)
                ->schema([
                    TextInput::make('target_address')
                        ->label('Куда отправить')
                        ->required()
                        ->default(fn (): string => static::defaultTelegramTarget($this->sourceTelegramMessage()))
                        ->helperText('@username, https://t.me/username или id. Если оставить исходный чат, ответ уйдёт reply на сообщение.')
                        ->columnSpanFull(),
                    Textarea::make('body')
                        ->label('Текст ответа')
                        ->required()
                        ->rows(8)
                        ->columnSpanFull(),
                ])
                ->action(function (array $data): void {
                    $message = $this->sourceTelegramMessage();

                    if ($message === null) {
                        Notification::make()
                            ->title('Нет Telegram-источника')
                            ->danger()
                            ->send();

                        return;
                    }

                    $targetAddress = static::normalizeTelegramTarget($data['target_address']);
                    $defaultTargetAddress = static::defaultTelegramTarget($message);

                    TelegramOutgoingMessage::query()->create([
                        'telegram_message_id' => $message->id,
                        'target_chat_id' => $message->chat_id,
                        'target_chat_username' => $message->chat_username,
                        'target_address' => $targetAddress,
                        'reply_to_message_id' => $targetAddress === $defaultTargetAddress ? $message->message_id : null,
                        'body' => $data['body'],
                        'status' => 'pending',
                    ]);

                    $this->getRecord()->markStatus('resume_sent');

                    Notification::make()
                        ->title('Ответ поставлен в очередь')
                        ->body('Отправка выполнится кнопкой на инфопанели.')
                        ->success()
                        ->send();
                }),
            EditAction::make()
                ->label('Редактировать'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...$this->statusRows(),
                $this->getInfolistContentComponent(),
                $this->getRelationManagersContentComponent(),
            ]);
    }

    private function statusRows(): array
    {
        return [
            Actions::make($this->statusActions([
                'new',
                'waiting_me',
                'resume_sent',
                'waiting_them',
            ]))->fullWidth(),
            Actions::make($this->statusActions(OpportunityOptions::negativeStatuses()))->fullWidth(),
        ];
    }

    private function statusActions(array $statuses): array
    {
        $labels = OpportunityOptions::statuses();

        return array_map(
            fn (string $status): Action => $this->statusAction($status, $labels[$status] ?? $status),
            $statuses,
        );
    }

    private function statusAction(string $status, string $label): Action
    {
        return Action::make('status_' . $status)
            ->label($label)
            ->color($this->statusColor($status))
            ->disabled(fn (): bool => $this->getRecord()->status === $status)
            ->action(function () use ($status, $label): void {
                /** @var Opportunity $record */
                $record = $this->getRecord();
                $record->markStatus($status);

                Notification::make()
                    ->title('Статус изменён')
                    ->body($label)
                    ->success()
                    ->send();
            });
    }

    private function statusColor(string $status): string
    {
        return match ($status) {
            'resume_sent' => 'success',
            'waiting_me' => 'warning',
            'waiting_them' => 'gray',
            'rejected', 'not_relevant', 'not_fit' => 'danger',
            default => 'info',
        };
    }

    private function sourceTelegramMessage(): ?TelegramMessage
    {
        /** @var Opportunity $record */
        $record = $this->getRecord();

        return $record->telegramMessages()
            ->latest('triaged_at')
            ->latest('id')
            ->first();
    }

    private static function defaultTelegramTarget(?TelegramMessage $message): string
    {
        if ($message === null) {
            return '';
        }

        if (filled($message->chat_username)) {
            return '@' . $message->chat_username;
        }

        return (string) $message->chat_id;
    }

    private static function normalizeTelegramTarget(string $targetAddress): string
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
}
