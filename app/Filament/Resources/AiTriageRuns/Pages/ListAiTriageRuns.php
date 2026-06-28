<?php

namespace App\Filament\Resources\AiTriageRuns\Pages;

use App\Filament\Resources\AiTriageRuns\AiTriageRunResource;
use App\Models\AiModel;
use App\Models\AiTriageRun;
use App\Support\Ai\Triage\AiTriageRunLauncher;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListAiTriageRuns extends ListRecords
{
    protected static string $resource = AiTriageRunResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('start')
                ->label('Запустить разбор')
                ->color('success')
                ->schema([
                    TextInput::make('limit')
                        ->label('Сколько сообщений')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(200)
                        ->default(25)
                        ->required(),
                    Select::make('source_status')
                        ->label('Какие сообщения')
                        ->options([
                            'new' => 'Новые',
                            'later' => 'Позже',
                        ])
                        ->default('new')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $run = AiTriageRun::query()->create([
                        'status' => 'queued',
                        'provider' => config('services.ai_triage.provider'),
                        'model' => AiModel::configuredModelId((string) config('services.ai_triage.provider')),
                        'source_status' => $data['source_status'],
                        'limit' => (int) $data['limit'],
                    ]);

                    AiTriageRunLauncher::launch($run);

                    Notification::make()
                        ->title('AI-задача запущена')
                        ->body('Задача #' . $run->id)
                        ->success()
                        ->send();
                }),
        ];
    }
}
