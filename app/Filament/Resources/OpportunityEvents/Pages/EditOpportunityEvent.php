<?php

namespace App\Filament\Resources\OpportunityEvents\Pages;

use App\Filament\Resources\OpportunityEvents\OpportunityEventResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOpportunityEvent extends EditRecord
{
    protected static string $resource = OpportunityEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
