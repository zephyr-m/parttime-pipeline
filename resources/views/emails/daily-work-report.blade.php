<x-mail::message>
# Отчет за {{ $report['date'] }}

## Главное

| Метрика | Значение |
| --- | ---: |
| Новых Telegram-сообщений | {{ $report['totals']['telegram_collected'] }} |
| Разобрано Telegram-сообщений | {{ $report['totals']['telegram_triaged'] }} |
| Создано возможностей | {{ $report['totals']['opportunities_created'] }} |
| Событий по возможностям | {{ $report['totals']['opportunity_events'] }} |
| Ответов поставлено в очередь | {{ $report['totals']['telegram_replies_queued'] }} |
| Ответов отправлено | {{ $report['totals']['telegram_replies_sent'] }} |
| AI-предложений создано | {{ $report['totals']['ai_suggestions_created'] }} |
| AI-запросов успешно | {{ $report['totals']['ai_requests_success'] }} |
| AI-запросов с ошибкой | {{ $report['totals']['ai_requests_failed'] }} |
| Команд запущено | {{ $report['totals']['commands_run'] }} |

@if ($report['telegram_decisions'] !== [])
## Решения по Telegram

@foreach ($report['telegram_decisions'] as $row)
- {{ $row['label'] }}: {{ $row['count'] }}
@endforeach
@endif

@if ($report['opportunity_statuses'] !== [])
## Новые возможности по статусам

@foreach ($report['opportunity_statuses'] as $row)
- {{ $row['label'] }}: {{ $row['count'] }}
@endforeach
@endif

@if ($report['ai_suggestion_reviews'] !== [])
## Проверка AI-предложений

@foreach ($report['ai_suggestion_reviews'] as $row)
- {{ $row['label'] }}: {{ $row['count'] }}
@endforeach
@endif

@if ($report['latest_opportunities']->isNotEmpty())
## Созданные возможности

@foreach ($report['latest_opportunities'] as $opportunity)
- {{ $opportunity->title }} @if ($opportunity->client_name)({{ $opportunity->client_name }})@endif
@endforeach
@endif

@if ($report['commands']->isNotEmpty())
## Последние команды

@foreach ($report['commands'] as $command)
- {{ $command->started_at?->format('H:i') }}: {{ $command->name }} — {{ $command->status }}
@endforeach
@endif

</x-mail::message>
