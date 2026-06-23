<?php

namespace App\Filament\Resources\OpportunityEvents\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class OpportunityEventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('opportunity_id')
                    ->relationship('opportunity', 'title')
                    ->required(),
                Select::make('type')
                    ->options([
                        'note' => 'Note',
                        'contacted' => 'Contacted',
                        'reply' => 'Reply',
                        'call' => 'Call',
                        'proposal' => 'Proposal',
                        'follow_up' => 'Follow-up',
                        'status_change' => 'Status change',
                        'won' => 'Won',
                        'lost' => 'Lost',
                    ])
                    ->required(),
                Textarea::make('body')
                    ->columnSpanFull(),
                DateTimePicker::make('happened_at')
                    ->required(),
            ]);
    }
}
