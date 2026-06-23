<?php

namespace App\Filament\Resources\OpportunityEvents\Schemas;

use App\Support\OpportunityOptions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class OpportunityEventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('opportunity_id')
                    ->label('Возможность')
                    ->relationship('opportunity', 'title')
                    ->required(),
                Select::make('type')
                    ->label('Тип события')
                    ->options(OpportunityOptions::events())
                    ->required(),
                Textarea::make('body')
                    ->label('Текст')
                    ->columnSpanFull(),
                DateTimePicker::make('happened_at')
                    ->label('Когда произошло')
                    ->required(),
            ]);
    }
}
