from datetime import UTC, datetime
import json

import psycopg
from psycopg.rows import dict_row
from psycopg.types.json import Jsonb


UPSERT_SQL = """
insert into telegram_messages (
    chat_id,
    chat_username,
    chat_title,
    message_id,
    message_url,
    author_id,
    author_name,
    text,
    raw,
    posted_at,
    collected_at,
    created_at,
    updated_at
) values (
    %(chat_id)s,
    %(chat_username)s,
    %(chat_title)s,
    %(message_id)s,
    %(message_url)s,
    %(author_id)s,
    %(author_name)s,
    %(text)s,
    %(raw)s,
    %(posted_at)s,
    %(collected_at)s,
    %(created_at)s,
    %(updated_at)s
)
on conflict (chat_id, message_id) do update set
    chat_username = excluded.chat_username,
    chat_title = excluded.chat_title,
    message_url = excluded.message_url,
    author_id = excluded.author_id,
    author_name = excluded.author_name,
    text = excluded.text,
    raw = excluded.raw,
    posted_at = excluded.posted_at,
    collected_at = excluded.collected_at,
    updated_at = excluded.updated_at
"""


def save_messages(dsn: str, rows: list[dict]) -> int:
    if not rows:
        return 0

    now = datetime.now(UTC)
    prepared = []

    for row in rows:
        prepared.append(
            {
                **row,
                "raw": Jsonb(json.loads(json.dumps(row["raw"], ensure_ascii=False, default=str))),
                "created_at": now,
                "updated_at": now,
            }
        )

    with psycopg.connect(dsn) as connection:
        with connection.cursor() as cursor:
            cursor.executemany(UPSERT_SQL, prepared)

    return len(prepared)


def fetch_enabled_telegram_sources(dsn: str) -> list[dict]:
    sql = """
    select id, title, source, import_limit
    from telegram_sources
    where is_enabled = true
    order by title
    """

    with psycopg.connect(dsn) as connection:
        with connection.cursor(row_factory=dict_row) as cursor:
            cursor.execute(sql)
            return list(cursor.fetchall())


def sync_env_sources(dsn: str, sources: list[str]) -> int:
    if not sources:
        return 0

    sql = """
    insert into telegram_sources (
        title,
        source,
        is_enabled,
        created_at,
        updated_at
    ) values (
        %(title)s,
        %(source)s,
        true,
        %(created_at)s,
        %(updated_at)s
    )
    on conflict (source) do nothing
    """
    now = datetime.now(UTC)
    rows = [
        {
            "title": source,
            "source": source,
            "created_at": now,
            "updated_at": now,
        }
        for source in sources
    ]

    with psycopg.connect(dsn) as connection:
        with connection.cursor() as cursor:
            cursor.executemany(sql, rows)

    return len(rows)


def sync_dialog_sources(dsn: str, sources: list[dict]) -> int:
    if not sources:
        return 0

    sql = """
    insert into telegram_sources (
        title,
        source,
        username,
        chat_id,
        is_enabled,
        created_at,
        updated_at
    ) values (
        %(title)s,
        %(source)s,
        %(username)s,
        %(chat_id)s,
        false,
        %(created_at)s,
        %(updated_at)s
    )
    on conflict (source) do update set
        title = excluded.title,
        username = excluded.username,
        chat_id = excluded.chat_id,
        updated_at = excluded.updated_at
    """
    now = datetime.now(UTC)
    rows = [
        {
            **source,
            "created_at": now,
            "updated_at": now,
        }
        for source in sources
    ]

    with psycopg.connect(dsn) as connection:
        with connection.cursor() as cursor:
            cursor.executemany(sql, rows)

    return len(rows)


def update_telegram_source_success(
    dsn: str,
    source_id: int,
    username: str | None,
    chat_id: int,
) -> None:
    sql = """
    update telegram_sources
    set username = %s,
        chat_id = %s,
        last_collected_at = %s,
        last_error = null,
        updated_at = %s
    where id = %s
    """
    now = datetime.now(UTC)

    with psycopg.connect(dsn) as connection:
        with connection.cursor() as cursor:
            cursor.execute(sql, (username, chat_id, now, now, source_id))


def update_telegram_source_error(dsn: str, source_id: int, error: str) -> None:
    sql = """
    update telegram_sources
    set last_error = %s,
        updated_at = %s
    where id = %s
    """

    with psycopg.connect(dsn) as connection:
        with connection.cursor() as cursor:
            cursor.execute(sql, (error, datetime.now(UTC), source_id))


def fetch_pending_outgoing_messages(dsn: str, limit: int = 20) -> list[dict]:
    sql = """
    select
        id,
        target_chat_id,
        target_chat_username,
        target_address,
        reply_to_message_id,
        body
    from telegram_outgoing_messages
    where status = 'pending'
    order by created_at
    limit %s
    """

    with psycopg.connect(dsn) as connection:
        with connection.cursor(row_factory=dict_row) as cursor:
            cursor.execute(sql, (limit,))
            return list(cursor.fetchall())


def mark_outgoing_message_sent(dsn: str, message_id: int, sent_message_id: int | None) -> None:
    sql = """
    update telegram_outgoing_messages
    set status = 'sent',
        sent_message_id = %s,
        sent_at = %s,
        error = null,
        updated_at = %s
    where id = %s
    """
    now = datetime.now(UTC)

    with psycopg.connect(dsn) as connection:
        with connection.cursor() as cursor:
            cursor.execute(sql, (sent_message_id, now, now, message_id))


def mark_outgoing_message_failed(dsn: str, message_id: int, error: str) -> None:
    sql = """
    update telegram_outgoing_messages
    set status = 'failed',
        error = %s,
        updated_at = %s
    where id = %s
    """

    with psycopg.connect(dsn) as connection:
        with connection.cursor() as cursor:
            cursor.execute(sql, (error, datetime.now(UTC), message_id))
