<?php

namespace App\Support;

use App\Models\SystemCommandRun;
use App\Models\TelegramOutgoingMessage;
use Symfony\Component\Process\Process;
use Throwable;

class DashboardCommandRunner
{
    public static function commands(): array
    {
        return [
            'telegram-sync-dialogs' => [
                'label' => 'Синхронизировать каналы',
                'description' => 'Подтянуть группы и каналы из Telegram',
            ],
            'telegram-once' => [
                'label' => 'Импортировать сообщения',
                'description' => 'Забрать свежие сообщения из включённых каналов',
            ],
            'telegram-send-pending' => [
                'label' => 'Отправить ответы',
                'description' => 'Отправить исходящие Telegram-ответы из очереди',
            ],
            'ai-triage-telegram' => [
                'label' => 'Разобрать Telegram ИИ',
                'description' => 'Создать AI-предложения для новых Telegram-сообщений',
            ],
            'ai-sync-openrouter-models' => [
                'label' => 'Обновить AI-модели',
                'description' => 'Получить список доступных моделей OpenRouter',
            ],
            'ai-sync-deepinfra-models' => [
                'label' => 'Обновить DeepInfra',
                'description' => 'Получить список доступных моделей DeepInfra',
            ],
            'daily-report' => [
                'label' => 'Отправить отчет',
                'description' => 'Собрать статистику за день и отправить отчет на почту',
            ],
            'test' => [
                'label' => 'Проверить систему',
                'description' => 'Запустить php artisan test',
            ],
        ];
    }

    public static function run(string $command): SystemCommandRun
    {
        $definition = static::commands()[$command] ?? null;

        if ($definition === null) {
            throw new \InvalidArgumentException('Команда не разрешена: ' . $command);
        }

        $startedAt = now();

        $run = SystemCommandRun::query()->create([
            'name' => $definition['label'],
            'command' => $command,
            'status' => 'running',
            'started_at' => $startedAt,
        ]);

        try {
            $process = new Process(['/run/current-system/sw/bin/just', $command], base_path());
            $process->setTimeout(180);
            $process->setEnv([
                'HOME' => env('HOME', '/home/zephyr'),
                'NIX_PATH' => env(
                    'NIX_PATH',
                    'nixpkgs=/nix/var/nix/profiles/per-user/root/channels/nixos:nixos-config=/etc/nixos/configuration.nix:/nix/var/nix/profiles/per-user/root/channels',
                ),
                'PATH' => env(
                    'PATH',
                    '/home/zephyr/.local/bin:/run/wrappers/bin:/home/zephyr/.nix-profile/bin:/nix/profile/bin:/home/zephyr/.local/state/nix/profile/bin:/etc/profiles/per-user/zephyr/bin:/nix/var/nix/profiles/default/bin:/run/current-system/sw/bin',
                ),
            ]);
            $process->run();
            $output = trim($process->getOutput());

            if ($command === 'telegram-send-pending') {
                $output = trim($output . "\n\n" . static::telegramOutgoingSummary());
            }

            $run->update([
                'status' => $process->isSuccessful() ? 'success' : 'failed',
                'exit_code' => $process->getExitCode(),
                'output' => $output,
                'error_output' => trim($process->getErrorOutput()),
                'duration_ms' => (int) $startedAt->diffInMilliseconds(now()),
                'finished_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $run->update([
                'status' => 'failed',
                'exit_code' => null,
                'error_output' => $exception->getMessage(),
                'duration_ms' => (int) $startedAt->diffInMilliseconds(now()),
                'finished_at' => now(),
            ]);
        }

        return $run->refresh();
    }

    private static function telegramOutgoingSummary(): string
    {
        $counts = TelegramOutgoingMessage::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $lines = [
            'Очередь исходящих:',
            '- ждёт отправки: ' . (int) ($counts['pending'] ?? 0),
            '- отправлено: ' . (int) ($counts['sent'] ?? 0),
            '- ошибок: ' . (int) ($counts['failed'] ?? 0),
        ];

        $latest = TelegramOutgoingMessage::query()
            ->latest('updated_at')
            ->limit(5)
            ->get(['status', 'target_address', 'target_chat_username', 'target_chat_id', 'body', 'error', 'sent_at', 'updated_at']);

        if ($latest->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'Последние ответы:';

            foreach ($latest as $message) {
                $target = $message->target_address
                    ?: ($message->target_chat_username ? '@' . $message->target_chat_username : (string) $message->target_chat_id);
                $text = str($message->body)->squish()->limit(80);
                $error = $message->status === 'failed' && filled($message->error)
                    ? ' | ошибка: ' . str($message->error)->squish()->limit(80)
                    : '';

                $lines[] = '- ' . $message->status . ' -> ' . $target . ': ' . $text . $error;
            }
        }

        return implode("\n", $lines);
    }
}
