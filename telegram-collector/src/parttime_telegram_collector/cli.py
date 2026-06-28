import asyncio
import argparse

from .config import load_config
from .storage import save_messages, sync_env_sources
from .telegram import collect_messages, list_dialogs, make_client, send_pending_messages, sync_dialogs


async def with_client(command: str) -> None:
    config = load_config()

    if command == "sync-sources":
        synced = sync_env_sources(config.db_dsn, config.sources)
        print(f"Synced Telegram sources from .env: {synced}")
        return

    client = make_client(config)

    try:
        if config.phone:
            await client.start(phone=config.phone)
        else:
            await client.start()

        if command == "dialogs":
            await list_dialogs(client)
            return

        if command == "sync-dialogs":
            await sync_dialogs(client, config)
            return

        if command == "send-pending":
            await send_pending_messages(client, config)
            return

        rows = await collect_messages(client, config)
    finally:
        await client.disconnect()

    saved = save_messages(config.db_dsn, rows)
    print(f"Saved Telegram messages: {saved}")


def main() -> None:
    parser = argparse.ArgumentParser(description="Telegram collector for Parttime Pipeline")
    parser.add_argument(
        "command",
        choices=["once", "dialogs", "sync-dialogs", "send-pending", "sync-sources"],
        default="once",
        nargs="?",
        help="once: collect messages; dialogs: print dialogs; sync-dialogs: import groups/channels into DB; send-pending: send queued replies; sync-sources: import TELEGRAM_SOURCES into DB",
    )

    args = parser.parse_args()
    asyncio.run(with_client(args.command))
