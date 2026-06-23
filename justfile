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

