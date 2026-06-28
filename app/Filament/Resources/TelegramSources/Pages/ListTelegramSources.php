<?php

namespace App\Filament\Resources\TelegramSources\Pages;

use App\Filament\Resources\TelegramSources\TelegramSourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTelegramSources extends ListRecords
{
    protected static string $resource = TelegramSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
