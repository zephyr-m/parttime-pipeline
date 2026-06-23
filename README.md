# Parttime Pipeline

Laravel + PostgreSQL + Filament tracker for part-time opportunities, contracts,
freelance leads, and follow-ups.

## Stack

- Laravel 13
- PostgreSQL 17
- Filament 5
- Nix shell for PHP/Composer/PostgreSQL client
- Docker Compose for local PostgreSQL

## Start

```bash
cd /home/zephyr/dev/work/parttime-pipeline
just postgres
just migrate
just serve
```

Open:

```text
http://127.0.0.1:8010/admin
```

Local dev login:

```text
admin@example.com
password
```

## Core Entities

`opportunities` track part-time leads:

- title
- client/company
- source and source URL
- contact and contact URL
- format
- hours per week
- rate type, amount, currency
- urgency
- status
- next action
- follow-up date
- notes

`opportunity_events` track history:

- contacted
- reply
- call
- proposal
- follow-up
- status change
- won/lost
- notes

## Useful Commands

```bash
just postgres
just migrate
just serve
just test
just admin-user
```

