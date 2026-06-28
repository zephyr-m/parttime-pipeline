<?php

namespace App\Filament\Resources\Opportunities\Tables;

use App\Models\Opportunity;
use App\Support\OpportunityOptions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OpportunitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('client_name')
                    ->label('Клиент')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('source')
                    ->label('Источник')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('hours_per_week')
                    ->label('Часов')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rate_amount')
                    ->label('Ставка')
                    ->money(fn (Opportunity $record): string => $record->currency)
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('urgency')
                    ->label('Срочность')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::urgency()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'urgent' => 'danger',
                        'hot' => 'warning',
                        'low' => 'gray',
                        default => 'info',
                    })
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::statuses()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'won' => 'success',
                        'not_relevant', 'rejected', 'not_fit', 'closed', 'lost' => 'danger',
                        'no_response' => 'gray',
                        'proposal_sent', 'negotiation', 'active_trial' => 'warning',
                        default => 'info',
                    })
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('next_action')
                    ->label('Следующее действие')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('follow_up_at')
                    ->label('Напомнить')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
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
            ->columnToggleFormColumns(2)
            ->filters([
                Filter::make('active')
                    ->label('Активные')
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', static::activeStatuses()))
                    ->toggle(),
                Filter::make('found')
                    ->label('Новые')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'found'))
                    ->toggle(),
                Filter::make('funnel')
                    ->label('Воронка')
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', static::funnelStatuses()))
                    ->toggle(),
                Filter::make('waiting')
                    ->label('Жду ответа')
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', ['contacted', 'proposal_sent', 'negotiation']))
                    ->toggle(),
                Filter::make('follow_up_due')
                    ->label('Напомнить сейчас')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNotNull('follow_up_at')
                        ->where('follow_up_at', '<=', now()))
                    ->toggle(),
                Filter::make('negative')
                    ->label('Минусы')
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', OpportunityOptions::negativeStatuses()))
                    ->toggle(),
                Filter::make('closed')
                    ->label('Закрытые')
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', ['won', ...OpportunityOptions::negativeStatuses()]))
                    ->toggle(),
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(OpportunityOptions::statuses()),
                SelectFilter::make('urgency')
                    ->label('Срочность')
                    ->options(OpportunityOptions::urgency()),
            ])
            ->deferFilters(false)
            ->persistFiltersInSession()
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                ViewAction::make()
                    ->label('Смотреть'),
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
                Action::make('not_relevant')
                    ->label('Не актуально')
                    ->color('danger')
                    ->action(fn (Opportunity $record) => static::mark($record, 'not_relevant')),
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
        $record->markStatus($status);
    }

    private static function activeStatuses(): array
    {
        return [
            'found',
            ...static::funnelStatuses(),
            'paused',
        ];
    }

    private static function funnelStatuses(): array
    {
        return [
            'contacted',
            'brief_received',
            'call_scheduled',
            'proposal_sent',
            'negotiation',
            'active_trial',
        ];
    }
}
