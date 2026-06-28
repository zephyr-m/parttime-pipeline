<?php

namespace App\Filament\Resources\OpportunityEvents;

use App\Filament\Resources\OpportunityEvents\Pages\CreateOpportunityEvent;
use App\Filament\Resources\OpportunityEvents\Pages\EditOpportunityEvent;
use App\Filament\Resources\OpportunityEvents\Pages\ListOpportunityEvents;
use App\Filament\Resources\OpportunityEvents\Schemas\OpportunityEventForm;
use App\Filament\Resources\OpportunityEvents\Tables\OpportunityEventsTable;
use App\Models\OpportunityEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class OpportunityEventResource extends Resource
{
    protected static ?string $model = OpportunityEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'событие';

    protected static ?string $pluralModelLabel = 'события';

    protected static ?string $navigationLabel = 'История';

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return OpportunityEventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OpportunityEventsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOpportunityEvents::route('/'),
            'create' => CreateOpportunityEvent::route('/create'),
            'edit' => EditOpportunityEvent::route('/{record}/edit'),
        ];
    }
}
