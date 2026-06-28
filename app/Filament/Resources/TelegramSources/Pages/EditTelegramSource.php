<?php

namespace App\Filament\Resources\TelegramSources\Pages;

use App\Filament\Resources\TelegramSources\TelegramSourceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTelegramSource extends EditRecord
{
    protected static string $resource = TelegramSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
