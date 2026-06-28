<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use App\Mail\DailyWorkReportMail;
use App\Models\AiModel;
use App\Models\AiTriageRun;
use App\Models\TelegramMessage;
use App\Models\User;
use App\Support\Ai\DeepInfraModelSync;
use App\Support\Ai\OpenRouterModelSync;
use App\Support\Ai\Triage\AiTriageService;
use App\Support\Reports\DailyWorkReport;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ai:triage-telegram {--limit=25} {--status=new}', function (AiTriageService $service) {
    $limit = max(1, min(200, (int) $this->option('limit')));
    $status = (string) $this->option('status');
    $run = AiTriageRun::query()->create([
        'status' => 'queued',
        'provider' => config('services.ai_triage.provider'),
        'model' => AiModel::configuredModelId((string) config('services.ai_triage.provider')),
        'source_status' => $status,
        'limit' => $limit,
    ]);

    $this->call('ai:triage-run', ['run' => $run->id]);
})->purpose('Create AI triage suggestions for Telegram messages');

Artisan::command('ai:triage-run {run}', function (AiTriageService $service) {
    $run = AiTriageRun::query()->findOrFail((int) $this->argument('run'));

    $messages = TelegramMessage::query()
        ->where('triage_status', $run->source_status)
        ->whereDoesntHave('aiSuggestions', fn ($query) => $query->where('status', 'pending'))
        ->latest('posted_at')
        ->limit($run->limit)
        ->get();

    $run->update([
        'status' => 'running',
        'total' => $messages->count(),
        'processed' => 0,
        'created' => 0,
        'failed' => 0,
        'started_at' => now(),
        'finished_at' => null,
        'last_error' => null,
    ]);

    foreach ($messages as $message) {
        $run->update(['current_telegram_message_id' => $message->id]);

        try {
            $service->suggest($message);
            $run->increment('created');
            $this->info('AI suggestion created for Telegram message #' . $message->id);
        } catch (\Throwable $exception) {
            $run->increment('failed');
            $run->update(['last_error' => $exception->getMessage()]);
            $this->warn('AI suggestion failed for Telegram message #' . $message->id . ': ' . $exception->getMessage());
        }

        $run->increment('processed');
    }

    $run->refresh();

    $run->update([
        'status' => $run->failed > 0 ? 'failed' : 'success',
        'current_telegram_message_id' => null,
        'finished_at' => now(),
    ]);

    $this->info('AI suggestions created: ' . $run->created);

    if ($run->failed > 0) {
        $this->warn('AI suggestions failed: ' . $run->failed);
        $this->warn('Details are available in AI-логи.');
    }
})->purpose('Process one tracked AI triage run');

Artisan::command('ai:triage-telegram-legacy {--limit=25} {--status=new}', function (AiTriageService $service) {
    $limit = max(1, min(200, (int) $this->option('limit')));
    $status = (string) $this->option('status');

    $messages = TelegramMessage::query()
        ->where('triage_status', $status)
        ->whereDoesntHave('aiSuggestions', fn ($query) => $query->where('status', 'pending'))
        ->latest('posted_at')
        ->limit($limit)
        ->get();

    $created = 0;
    $failed = 0;

    foreach ($messages as $message) {
        try {
            $service->suggest($message);
            $created++;
        } catch (\Throwable $exception) {
            $failed++;
            $this->warn('AI suggestion failed for Telegram message #' . $message->id . ': ' . $exception->getMessage());
        }
    }

    $this->info('AI suggestions created: ' . $created);

    if ($failed > 0) {
        $this->warn('AI suggestions failed: ' . $failed);
        $this->warn('Details are available in AI-логи.');
    }
})->purpose('Create AI triage suggestions without tracked run');

Artisan::command('ai:sync-openrouter-models', function () {
    $count = OpenRouterModelSync::sync();

    $this->info('OpenRouter models synced: ' . $count);
})->purpose('Sync OpenRouter models into local database');

Artisan::command('ai:sync-deepinfra-models', function () {
    $count = DeepInfraModelSync::sync();

    $this->info('DeepInfra models synced: ' . $count);
})->purpose('Sync DeepInfra models into local database');

Artisan::command('report:daily-work {--date=} {--to=}', function () {
    $recipient = $this->option('to') ?: env('REPORT_RECIPIENT_EMAIL') ?: User::query()->value('email');

    if (! is_string($recipient) || trim($recipient) === '') {
        $this->error('REPORT_RECIPIENT_EMAIL is not configured and no user email was found.');

        return 1;
    }

    $date = $this->option('date');
    $report = DailyWorkReport::build(is_string($date) && $date !== '' ? $date : null);

    Mail::to($recipient)->send(new DailyWorkReportMail($report));

    $this->info('Daily work report sent to ' . $recipient);
    $this->line('Telegram triaged: ' . $report['totals']['telegram_triaged']);
    $this->line('Opportunities created: ' . $report['totals']['opportunities_created']);
    $this->line('Replies sent: ' . $report['totals']['telegram_replies_sent']);
})->purpose('Send daily work report by email');
