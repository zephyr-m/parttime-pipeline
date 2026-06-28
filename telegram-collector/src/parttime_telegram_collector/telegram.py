from datetime import UTC, datetime
from pathlib import Path
from typing import Any

from telethon import TelegramClient
from telethon.tl.types import Channel, Chat, User

from .config import Config
from .storage import (
    fetch_enabled_telegram_sources,
    fetch_pending_outgoing_messages,
    mark_outgoing_message_failed,
    mark_outgoing_message_sent,
    sync_dialog_sources,
    update_telegram_source_error,
    update_telegram_source_success,
)


def make_client(config: Config) -> TelegramClient:
    session_path = Path(config.session_path)
    session_path.parent.mkdir(parents=True, exist_ok=True)

    return TelegramClient(str(session_path), config.api_id, config.api_hash)


async def collect_messages(client: TelegramClient, config: Config) -> list[dict]:
    rows = []
    sources = _collect_sources(config)

    for source in sources:
        try:
            entity = await client.get_entity(source["source"])
        except ValueError as exception:
            print(f'Skipped Telegram source: cannot find "{source["source"]}"')
            _mark_source_error(config, source, str(exception))
            continue

        chat_id = int(entity.id)
        chat_username = getattr(entity, "username", None)
        chat_title = _entity_title(entity)
        limit = source["import_limit"] or config.limit

        _mark_source_success(config, source, chat_username, chat_id)

        async for message in client.iter_messages(entity, limit=limit):
            if not message.message:
                continue

            rows.append(
                {
                    "chat_id": chat_id,
                    "chat_username": chat_username,
                    "chat_title": chat_title,
                    "message_id": int(message.id),
                    "message_url": _message_url(chat_username, message.id),
                    "author_id": int(message.sender_id) if message.sender_id else None,
                    "author_name": await _sender_name(message),
                    "text": message.message,
                    "raw": message.to_dict(),
                    "posted_at": message.date.astimezone(UTC),
                    "collected_at": datetime.now(UTC),
                }
            )

    return rows


def _collect_sources(config: Config) -> list[dict]:
    db_sources = fetch_enabled_telegram_sources(config.db_dsn)

    if db_sources:
        return db_sources

    return [
        {
            "id": None,
            "title": source,
            "source": source,
            "import_limit": None,
        }
        for source in config.sources
    ]


def _mark_source_success(
    config: Config,
    source: dict,
    username: str | None,
    chat_id: int,
) -> None:
    if source["id"] is None:
        return

    update_telegram_source_success(config.db_dsn, source["id"], username, chat_id)


def _mark_source_error(config: Config, source: dict, error: str) -> None:
    if source["id"] is None:
        return

    update_telegram_source_error(config.db_dsn, source["id"], error)


async def list_dialogs(client: TelegramClient, limit: int = 200) -> None:
    async for dialog in client.iter_dialogs(limit=limit):
        entity = dialog.entity
        username = getattr(entity, "username", None)
        title = _entity_title(entity) or dialog.name
        entity_id = getattr(entity, "id", None)

        username_text = f"@{username}" if username else "-"
        print(f"{title}\t{username_text}\t{entity_id}")


async def sync_dialogs(client: TelegramClient, config: Config, limit: int = 500) -> None:
    sources = []

    async for dialog in client.iter_dialogs(limit=limit):
        entity = dialog.entity

        if not isinstance(entity, (Channel, Chat)):
            continue

        username = getattr(entity, "username", None)
        chat_id = int(entity.id)
        title = _entity_title(entity) or dialog.name or str(chat_id)

        sources.append(
            {
                "title": title,
                "source": username or str(chat_id),
                "username": username,
                "chat_id": chat_id,
            }
        )

    synced = sync_dialog_sources(config.db_dsn, sources)
    print(f"Synced Telegram dialogs into sources: {synced}")


async def send_pending_messages(client: TelegramClient, config: Config) -> None:
    messages = fetch_pending_outgoing_messages(config.db_dsn)

    for message in messages:
        try:
            entity = await _resolve_target(client, message)
            sent = await client.send_message(
                entity,
                message["body"],
                reply_to=message["reply_to_message_id"],
            )
            mark_outgoing_message_sent(config.db_dsn, message["id"], getattr(sent, "id", None))
            print(f"Sent Telegram outgoing message: {message['id']}")
        except Exception as exception:
            mark_outgoing_message_failed(config.db_dsn, message["id"], str(exception))
            print(f"Failed Telegram outgoing message {message['id']}: {exception}")


async def _resolve_target(client: TelegramClient, message: dict) -> Any:
    if message["target_address"]:
        address = message["target_address"].strip()

        if address.startswith("@"):
            return await client.get_entity(address[1:])

        if address.startswith("https://t.me/"):
            return await client.get_entity(address.removeprefix("https://t.me/"))

        if address.startswith("http://t.me/"):
            return await client.get_entity(address.removeprefix("http://t.me/"))

        if address.startswith("t.me/"):
            return await client.get_entity(address.removeprefix("t.me/"))

        if address.lstrip("-").isdigit():
            return await client.get_entity(int(address))

        return await client.get_entity(address)

    if message["target_chat_username"]:
        return await client.get_entity(message["target_chat_username"])

    return await client.get_entity(int(message["target_chat_id"]))


def _entity_title(entity: Any) -> str | None:
    if isinstance(entity, User):
        parts = [entity.first_name, entity.last_name]
        return " ".join(part for part in parts if part) or entity.username

    if isinstance(entity, (Channel, Chat)):
        return entity.title

    return getattr(entity, "title", None)


def _message_url(username: str | None, message_id: int) -> str | None:
    if not username:
        return None

    return f"https://t.me/{username}/{message_id}"


async def _sender_name(message: Any) -> str | None:
    sender = await message.get_sender()

    if sender is None:
        return None

    return _entity_title(sender)
