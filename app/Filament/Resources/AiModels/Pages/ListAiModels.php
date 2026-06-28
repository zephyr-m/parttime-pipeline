<?php

namespace App\Filament\Resources\AiModels\Pages;

use App\Filament\Resources\AiModels\AiModelResource;
use App\Support\Ai\DeepInfraModelSync;
use App\Support\Ai\OpenRouterModelSync;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListAiModels extends ListRecords
{
    protected static string $resource = AiModelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_openrouter')
                ->label('Обновить OpenRouter')
                ->color('info')
                ->requiresConfirmation()
                ->action(function (): void {
                    $count = OpenRouterModelSync::sync();

                    Notification::make()
                        ->title('Модели обновлены')
                        ->body('Получено моделей: ' . $count)
                        ->success()
                        ->send();
                }),
            Action::make('sync_deepinfra')
                ->label('Обновить DeepInfra')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function (): void {
                    $count = DeepInfraModelSync::sync();

                    Notification::make()
                        ->title('Модели DeepInfra обновлены')
                        ->body('Получено моделей: ' . $count)
                        ->success()
                        ->send();
                }),
        ];
    }
}
