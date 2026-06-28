<?php

namespace App\Filament\Resources\AiModels\Tables;

use App\Models\AiModel;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AiModelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('is_enabled')
                    ->label('Активна')
                    ->boolean()
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('is_free')
                    ->label('Free')
                    ->boolean()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('model_id')
                    ->label('Model ID')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('context_length')
                    ->label('Контекст')
                    ->numeric()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('prompt_price')
                    ->label('Prompt price')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('completion_price')
                    ->label('Completion price')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('description')
                    ->label('Описание')
                    ->limit(120)
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('synced_at')
                    ->label('Обновлено')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->defaultSort('is_enabled', 'desc')
            ->columnToggleFormColumns(2)
            ->filters([
                Filter::make('enabled')
                    ->label('Активная')
                    ->query(fn (Builder $query): Builder => $query->where('is_enabled', true))
                    ->toggle(),
                Filter::make('free')
                    ->label('Free')
                    ->query(fn (Builder $query): Builder => $query->where('is_free', true))
                    ->toggle(),
                SelectFilter::make('provider')
                    ->label('Провайдер')
                    ->options(fn (): array => AiModel::query()
                        ->orderBy('provider')
                        ->pluck('provider', 'provider')
                        ->all()),
            ])
            ->deferFilters(false)
            ->persistFiltersInSession()
            ->recordActions([
                Action::make('use')
                    ->label('Использовать')
                    ->color('success')
                    ->visible(fn (AiModel $record): bool => ! $record->is_enabled)
                    ->requiresConfirmation()
                    ->action(function (AiModel $record): void {
                        AiModel::query()
                            ->where('provider', $record->provider)
                            ->where('id', '!=', $record->id)
                            ->update(['is_enabled' => false]);

                        $record->update(['is_enabled' => true]);

                        Notification::make()
                            ->title('AI-модель выбрана')
                            ->body($record->model_id)
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
