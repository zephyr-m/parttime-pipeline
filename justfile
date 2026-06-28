default:
    just --list

postgres:
    docker compose up -d postgres

migrate:
    nix-shell --run 'php artisan migrate'

serve:
    nix-shell --run 'php artisan serve --host=127.0.0.1 --port=8010'

test:
    nix-shell --run 'php artisan test'

admin-user:
    nix-shell --run 'php artisan filament:make-user --name=Zephyr --email=admin@example.com --password=password --panel=admin --no-interaction'

telegram-install:
    nix-shell -p python3 --run 'cd telegram-collector && python -m venv .venv && .venv/bin/pip install -e .'

telegram-once:
    nix-shell -p python3 --run 'cd telegram-collector && .venv/bin/telegram-collector once'

telegram-dialogs:
    nix-shell -p python3 --run 'cd telegram-collector && .venv/bin/telegram-collector dialogs'

telegram-sync-dialogs:
    nix-shell -p python3 --run 'cd telegram-collector && .venv/bin/telegram-collector sync-dialogs'

telegram-send-pending:
    nix-shell -p python3 --run 'cd telegram-collector && .venv/bin/telegram-collector send-pending'

telegram-sync-sources:
    nix-shell -p python3 --run 'cd telegram-collector && .venv/bin/telegram-collector sync-sources'

ai-triage-telegram:
    nix-shell --run 'php artisan ai:triage-telegram'

ai-sync-openrouter-models:
    nix-shell --run 'php artisan ai:sync-openrouter-models'

ai-sync-deepinfra-models:
    nix-shell --run 'php artisan ai:sync-deepinfra-models'

daily-report:
    nix-shell --run 'php artisan report:daily-work'
