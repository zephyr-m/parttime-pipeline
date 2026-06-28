<?php

namespace App\Support\Reports;

use App\Models\AiRequestLog;
use App\Models\AiTriageRun;
use App\Models\Opportunity;
use App\Models\OpportunityEvent;
use App\Models\SystemCommandRun;
use App\Models\TelegramAiSuggestion;
use App\Models\TelegramMessage;
use App\Models\TelegramOutgoingMessage;
use App\Support\OpportunityOptions;
use App\Support\TelegramMessageOptions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class DailyWorkReport
{
    public static function build(?string $date = null): array
    {
        $day = CarbonImmutable::parse($date ?? 'today', config('app.timezone'));
        $start = $day->startOfDay();
        $end = $day->endOfDay();

        $telegramDecisions = static::countsBy(
            TelegramMessage::query()
                ->whereBetween('triaged_at', [$start, $end])
                ->selectRaw('triage_status, count(*) as total')
                ->groupBy('triage_status')
                ->pluck('total', 'triage_status'),
            TelegramMessageOptions::triageStatuses(),
        );

        $opportunityStatuses = static::countsBy(
            Opportunity::query()
                ->whereBetween('created_at', [$start, $end])
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            OpportunityOptions::statuses(),
        );

        $aiSuggestionReviews = static::countsBy(
            TelegramAiSuggestion::query()
                ->whereBetween('reviewed_at', [$start, $end])
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            [
                'accepted' => 'Принято',
                'rejected' => 'Отклонено',
            ],
        );

        $commands = SystemCommandRun::query()
            ->whereBetween('started_at', [$start, $end])
            ->latest('started_at')
            ->limit(10)
            ->get(['name', 'status', 'duration_ms', 'started_at']);

        return [
            'date' => $day->toDateString(),
            'period' => [
                'start' => $start,
                'end' => $end,
            ],
            'totals' => [
                'telegram_collected' => TelegramMessage::query()->whereBetween('collected_at', [$start, $end])->count(),
                'telegram_triaged' => TelegramMessage::query()->whereBetween('triaged_at', [$start, $end])->count(),
                'opportunities_created' => Opportunity::query()->whereBetween('created_at', [$start, $end])->count(),
                'opportunity_events' => OpportunityEvent::query()->whereBetween('happened_at', [$start, $end])->count(),
                'telegram_replies_queued' => TelegramOutgoingMessage::query()->whereBetween('created_at', [$start, $end])->count(),
                'telegram_replies_sent' => TelegramOutgoingMessage::query()->whereBetween('sent_at', [$start, $end])->count(),
                'ai_suggestions_created' => TelegramAiSuggestion::query()->whereBetween('created_at', [$start, $end])->count(),
                'ai_requests_success' => AiRequestLog::query()->whereBetween('started_at', [$start, $end])->where('status', 'success')->count(),
                'ai_requests_failed' => AiRequestLog::query()->whereBetween('started_at', [$start, $end])->where('status', 'failed')->count(),
                'ai_runs_finished' => AiTriageRun::query()->whereBetween('finished_at', [$start, $end])->count(),
                'commands_run' => SystemCommandRun::query()->whereBetween('started_at', [$start, $end])->count(),
            ],
            'telegram_decisions' => $telegramDecisions,
            'opportunity_statuses' => $opportunityStatuses,
            'ai_suggestion_reviews' => $aiSuggestionReviews,
            'latest_opportunities' => Opportunity::query()
                ->whereBetween('created_at', [$start, $end])
                ->latest()
                ->limit(8)
                ->get(['title', 'client_name', 'status', 'rate_amount', 'currency', 'created_at']),
            'commands' => $commands,
        ];
    }

    private static function countsBy(Collection $counts, array $labels): array
    {
        return collect($labels)
            ->map(fn (string $label, string $status): array => [
                'status' => $status,
                'label' => $label,
                'count' => (int) ($counts[$status] ?? 0),
            ])
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->values()
            ->all();
    }
}
