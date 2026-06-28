# Telegram Collector

Отдельный сборщик Telegram-сообщений для `Parttime Pipeline`.

Он работает как Telegram-клиент через MTProto, читает выбранные паблики/чаты и складывает сообщения в таблицу `telegram_messages` в PostgreSQL.

## Настройка

1. Получи `api_id` и `api_hash` на <https://my.telegram.org>.
2. Скопируй `.env.example` в `.env`.
3. Заполни:

```dotenv
TELEGRAM_API_ID=123456
TELEGRAM_API_HASH=...
TELEGRAM_PHONE=+77000000000
TELEGRAM_SOURCES=some_channel,another_channel
```

Источники импорта лучше добавлять в Laravel-админке в разделе `Каналы`.
`TELEGRAM_SOURCES` остался только как fallback, если таблица каналов пустая.

Чтобы подтянуть список групп и каналов из твоего Telegram-аккаунта в админку:

```bash
just telegram-sync-dialogs
```

Новые найденные каналы добавляются с выключенным импортом. В админке включи
галочку `Импорт` только у нужных источников.

## Запуск

Из корня Laravel-проекта:

```bash
just telegram-install
just telegram-once
```

При первом запуске Telegram попросит код авторизации. Сессия сохранится в `telegram-collector/storage/telegram.session`, поэтому повторно вводить код обычно не нужно.

## Важно

Не коммить `.env` и `storage/telegram.session`: это доступ к твоему Telegram-аккаунту.

## Отправка ответов

В админке можно поставить ответ в очередь. Отправка выполняется отдельной
командой:

```bash
just telegram-send-pending
```

Telegram отправит сообщение только если аккаунт имеет право писать в выбранный
чат/группу/диалог.
