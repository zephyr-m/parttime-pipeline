<?php

namespace App\Filament\Resources\Opportunities\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class OpportunityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                TextInput::make('client_name'),
                TextInput::make('source'),
                Textarea::make('source_url')
                    ->columnSpanFull(),
                TextInput::make('contact_name'),
                Textarea::make('contact_url')
                    ->columnSpanFull(),
                Select::make('format')
                    ->options([
                        'part_time' => 'Part-time',
                        'contract' => 'Contract',
                        'freelance' => 'Freelance',
                        'consulting' => 'Consulting',
                    ])
                    ->required()
                    ->default('part_time'),
                TextInput::make('hours_per_week')
                    ->numeric(),
                Select::make('rate_type')
                    ->options([
                        'hourly' => 'Hourly',
                        'fixed' => 'Fixed',
                        'monthly' => 'Monthly',
                    ])
                    ->required()
                    ->default('monthly'),
                TextInput::make('rate_amount')
                    ->numeric(),
                TextInput::make('currency')
                    ->required()
                    ->default('KZT'),
                TextInput::make('timezone'),
                Select::make('urgency')
                    ->options([
                        'low' => 'Low',
                        'normal' => 'Normal',
                        'hot' => 'Hot',
                        'urgent' => 'Urgent',
                    ])
                    ->required()
                    ->default('normal'),
                Select::make('status')
                    ->options([
                        'found' => 'Found',
                        'contacted' => 'Contacted',
                        'brief_received' => 'Brief received',
                        'call_scheduled' => 'Call scheduled',
                        'proposal_sent' => 'Proposal sent',
                        'negotiation' => 'Negotiation',
                        'active_trial' => 'Active trial',
                        'won' => 'Won',
                        'lost' => 'Lost',
                        'no_response' => 'No response',
                        'paused' => 'Paused',
                    ])
                    ->required()
                    ->default('found'),
                TextInput::make('next_action'),
                DateTimePicker::make('follow_up_at'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
