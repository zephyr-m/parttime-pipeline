<?php

namespace App\Filament\Widgets;

use App\Models\SystemCommandRun;
use App\Support\DashboardCommandRunner;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\HtmlString;

class CommandRunsWidget extends TableWidget
{
    protected static ?int $sort = 100;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Команды')
            ->description('Запуск рабочих команд без консоли')
            ->query(SystemCommandRun::query()->latest('started_at'))
            ->columns([
                TextColumn::make('name')
                    ->label('Команда')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'success' => 'Успешно',
                        'failed' => 'Ошибка',
                        'running' => 'Выполняется',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'failed' => 'danger',
                        'running' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('exit_code')
                    ->label('Код')
                    ->placeholder('-'),
                TextColumn::make('duration_ms')
                    ->label('Время')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '-' : round($state / 1000, 1) . ' сек'),
                TextColumn::make('started_at')
                    ->label('Запущено')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('result')
                    ->label('Вывод')
                    ->state(fn (SystemCommandRun $record): string => static::fullOutput($record))
                    ->limit(80)
                    ->placeholder('-'),
            ])
            ->headerActions($this->commandActions())
            ->recordActions([
                Action::make('show_output')
                    ->label('Вывод')
                    ->modalHeading(fn (SystemCommandRun $record): string => $record->name)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрыть')
                    ->modalContent(fn (SystemCommandRun $record): HtmlString => new HtmlString(
                        '<pre style="white-space: pre-wrap; word-break: break-word;">' .
                        e(static::fullOutput($record)) .
                        '</pre>'
                    )),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }

    private function commandActions(): array
    {
        return collect(DashboardCommandRunner::commands())
            ->map(fn (array $definition, string $command): Action => Action::make($command)
                ->label($definition['label'])
                ->color($this->commandColor($command))
                ->requiresConfirmation()
                ->modalDescription($definition['description'])
                ->action(function () use ($command): void {
                    $run = DashboardCommandRunner::run($command);

                    Notification::make()
                        ->title($run->status === 'success' ? 'Команда выполнена' : 'Команда завершилась ошибкой')
                        ->body($run->name)
                        ->color($run->status === 'success' ? 'success' : 'danger')
                        ->send();
                }))
            ->values()
            ->all();
    }

    private function commandColor(string $command): string
    {
        return match ($command) {
            'telegram-once' => 'success',
            'telegram-send-pending' => 'warning',
            'daily-report' => 'success',
            'test' => 'gray',
            default => 'info',
        };
    }

    private static function fullOutput(SystemCommandRun $record): string
    {
        $parts = [];

        if (filled($record->output)) {
            $parts[] = $record->output;
        }

        if ($record->status !== 'success' && filled($record->error_output)) {
            $parts[] = "ERROR:\n" . $record->error_output;
        }

        return $parts === [] ? 'Команда не вернула текстовый вывод.' : implode("\n\n", $parts);
    }
}
