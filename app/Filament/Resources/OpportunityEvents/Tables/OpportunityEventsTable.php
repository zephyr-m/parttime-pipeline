<?php

namespace App\Filament\Resources\OpportunityEvents\Tables;

use App\Support\OpportunityOptions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OpportunityEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('opportunity.title')
                    ->label('Возможность')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('type')
                    ->label('Тип')
                    ->formatStateUsing(fn (string $state): string => OpportunityOptions::events()[$state] ?? $state)
                    ->badge()
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('body')
                    ->label('Текст')
                    ->limit(60)
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('happened_at')
                    ->label('Когда произошло')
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
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options(OpportunityOptions::events()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
