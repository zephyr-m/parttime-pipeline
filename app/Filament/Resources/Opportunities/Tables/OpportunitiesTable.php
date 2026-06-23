<?php

namespace App\Filament\Resources\Opportunities\Tables;

use App\Models\Opportunity;
use App\Support\OpportunityOptions;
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
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client_name')
                    ->label('Клиент')
                    ->searchable(),
                TextColumn::make('source')
                    ->label('Источник')
                    ->searchable(),
                TextColumn::make('hours_per_week')
                    ->label('Часов')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('rate_amount')
                    ->label('Ставка')
                    ->money(fn (Opportunity $record): string => $record->currency)
                    ->numeric()
                    ->sortable(),
                TextColumn::make('urgency')
                    ->label('Срочность')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::urgency()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'urgent' => 'danger',
                        'hot' => 'warning',
                        'low' => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::statuses()[$state] ?? $state)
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
                    ->label('Следующее действие')
                    ->searchable(),
                TextColumn::make('follow_up_at')
                    ->label('Напомнить')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Обновлено')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(OpportunityOptions::statuses()),
                SelectFilter::make('urgency')
                    ->label('Срочность')
                    ->options(OpportunityOptions::urgency()),
            ])
            ->recordActions([
                Action::make('contacted')
                    ->label('Написал')
                    ->action(fn (Opportunity $record) => static::mark($record, 'contacted')),
                Action::make('proposal_sent')
                    ->label('Предложение')
                    ->action(fn (Opportunity $record) => static::mark($record, 'proposal_sent')),
                Action::make('won')
                    ->label('Взяли')
                    ->color('success')
                    ->action(fn (Opportunity $record) => static::mark($record, 'won')),
                Action::make('lost')
                    ->label('Потеряно')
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
            'body' => 'Статус изменён на: ' . (OpportunityOptions::statuses()[$status] ?? $status),
            'happened_at' => now(),
        ]);
    }
}
