<?php

namespace App\Filament\Resources\TelegramOutgoingMessages\Pages;

use App\Filament\Resources\TelegramOutgoingMessages\TelegramOutgoingMessageResource;
use Filament\Resources\Pages\ListRecords;

class ListTelegramOutgoingMessages extends ListRecords
{
    protected static string $resource = TelegramOutgoingMessageResource::class;
}
