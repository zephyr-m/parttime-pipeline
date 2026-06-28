<?php

namespace App\Support\Ai\Triage;

use App\Models\AiTriageRun;
use RuntimeException;
use Symfony\Component\Process\Process;

class AiTriageRunLauncher
{
    public static function launch(AiTriageRun $run): void
    {
        $run->update([
            'status' => 'starting',
            'last_error' => null,
        ]);

        $logPath = storage_path('logs/ai-triage-run-' . $run->id . '.log');
        $php = PHP_BINARY ?: 'php';
        $nixPath = env(
            'NIX_PATH',
            'nixpkgs=/nix/var/nix/profiles/per-user/root/channels/nixos:nixos-config=/etc/nixos/configuration.nix:/nix/var/nix/profiles/per-user/root/channels',
        );
        $path = env(
            'PATH',
            '/home/zephyr/.local/bin:/run/wrappers/bin:/home/zephyr/.nix-profile/bin:/nix/profile/bin:/home/zephyr/.local/state/nix/profile/bin:/etc/profiles/per-user/zephyr/bin:/nix/var/nix/profiles/default/bin:/run/current-system/sw/bin',
        );
        $home = env('HOME', '/home/zephyr');

        $command = sprintf(
            'cd %s && HOME=%s NIX_PATH=%s PATH=%s setsid %s artisan ai:triage-run %d </dev/null >> %s 2>&1 & echo $!',
            escapeshellarg(base_path()),
            escapeshellarg($home),
            escapeshellarg($nixPath),
            escapeshellarg($path),
            escapeshellarg($php),
            $run->id,
            escapeshellarg($logPath),
        );

        $process = Process::fromShellCommandline($command);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            $run->update([
                'status' => 'failed',
                'last_error' => trim($process->getErrorOutput()) ?: trim($process->getOutput()),
                'finished_at' => now(),
            ]);

            throw new RuntimeException('Не удалось запустить AI-задачу: ' . $run->last_error);
        }
    }
}
