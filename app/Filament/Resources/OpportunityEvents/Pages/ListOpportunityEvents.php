<?php

namespace App\Filament\Resources\OpportunityEvents\Pages;

use App\Filament\Resources\OpportunityEvents\OpportunityEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOpportunityEvents extends ListRecords
{
    protected static string $resource = OpportunityEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
