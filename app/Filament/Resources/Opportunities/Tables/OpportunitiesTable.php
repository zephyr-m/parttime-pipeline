<?php

namespace App\Filament\Resources\Opportunities\Tables;

use App\Models\Opportunity;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OpportunitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client_name')
                    ->searchable(),
                TextColumn::make('source')
                    ->searchable(),
                TextColumn::make('hours_per_week')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('rate_amount')
                    ->money(fn (Opportunity $record): string => $record->currency)
                    ->numeric()
                    ->sortable(),
                TextColumn::make('urgency')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'urgent' => 'danger',
                        'hot' => 'warning',
                        'low' => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'won' => 'success',
                        'lost' => 'danger',
                        'no_response' => 'gray',
                        'proposal_sent', 'negotiation', 'active_trial' => 'warning',
                        default => 'info',
                    })
                    ->searchable(),
                TextColumn::make('next_action')
                    ->searchable(),
                TextColumn::make('follow_up_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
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
                    ]),
                SelectFilter::make('urgency')
                    ->options([
                        'low' => 'Low',
                        'normal' => 'Normal',
                        'hot' => 'Hot',
                        'urgent' => 'Urgent',
                    ]),
            ])
            ->recordActions([
                Action::make('contacted')
                    ->label('Contacted')
                    ->action(fn (Opportunity $record) => static::mark($record, 'contacted')),
                Action::make('proposal_sent')
                    ->label('Proposal sent')
                    ->action(fn (Opportunity $record) => static::mark($record, 'proposal_sent')),
                Action::make('won')
                    ->label('Won')
                    ->color('success')
                    ->action(fn (Opportunity $record) => static::mark($record, 'won')),
                Action::make('lost')
                    ->label('Lost')
                    ->color('danger')
                    ->action(fn (Opportunity $record) => static::mark($record, 'lost')),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function mark(Opportunity $record, string $status): void
    {
        $record->update(['status' => $status]);

        $record->events()->create([
            'type' => 'status_change',
            'body' => "Status changed to {$status}",
            'happened_at' => now(),
        ]);
    }
}
