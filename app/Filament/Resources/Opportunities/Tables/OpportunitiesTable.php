<?php

namespace App\Filament\Resources\Opportunities\Tables;

use App\Models\Opportunity;
use App\Support\OpportunityOptions;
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
                        'resume_sent' => 'success',
                        'waiting_me' => 'warning',
                        'waiting_them' => 'gray',
                        'rejected', 'not_relevant', 'not_fit' => 'danger',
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
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', array_keys(OpportunityOptions::statuses())))
                    ->toggle(),
                Filter::make('new')
                    ->label('Новые')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'new'))
                    ->toggle(),
                Filter::make('waiting_me')
                    ->label('Ждут меня')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'waiting_me'))
                    ->toggle(),
                Filter::make('resume_sent')
                    ->label('Резюме отправил')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'resume_sent'))
                    ->toggle(),
                Filter::make('waiting_them')
                    ->label('Жду я')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'waiting_them'))
                    ->toggle(),
                Filter::make('follow_up_due')
                    ->label('Напомнить сейчас')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNotNull('follow_up_at')
                        ->where('follow_up_at', '<=', now()))
                    ->toggle(),
                Filter::make('negative')
                    ->label('Отвалилось')
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', OpportunityOptions::negativeStatuses()))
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
                EditAction::make()
                    ->label('Редактировать'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

}
