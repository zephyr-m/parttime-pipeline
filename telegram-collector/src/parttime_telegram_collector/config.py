from dataclasses import dataclass
from pathlib import Path
import os

from dotenv import load_dotenv


@dataclass(frozen=True)
class Config:
    api_id: int
    api_hash: str
    phone: str | None
    session_path: str
    sources: list[str]
    limit: int
    db_host: str
    db_port: int
    db_name: str
    db_user: str
    db_password: str

    @property
    def db_dsn(self) -> str:
        return (
            f"host={self.db_host} "
            f"port={self.db_port} "
            f"dbname={self.db_name} "
            f"user={self.db_user} "
            f"password={self.db_password}"
        )


def load_config() -> Config:
    base_path = Path(__file__).resolve().parents[2]
    env_path = base_path / ".env"
    load_dotenv(env_path)

    api_id = os.getenv("TELEGRAM_API_ID")
    api_hash = os.getenv("TELEGRAM_API_HASH")

    if not api_id or not api_hash:
        raise RuntimeError("Заполни TELEGRAM_API_ID и TELEGRAM_API_HASH в telegram-collector/.env")

    sources = [
        source.strip().removeprefix("@")
        for source in os.getenv("TELEGRAM_SOURCES", "").split(",")
        if source.strip()
    ]

    session_path = Path(os.getenv("TELEGRAM_SESSION", "storage/telegram.session"))

    if not session_path.is_absolute():
        session_path = base_path / session_path

    return Config(
        api_id=int(api_id),
        api_hash=api_hash,
        phone=os.getenv("TELEGRAM_PHONE"),
        session_path=str(session_path),
        sources=sources,
        limit=int(os.getenv("TELEGRAM_LIMIT", "50")),
        db_host=os.getenv("DB_HOST", "127.0.0.1"),
        db_port=int(os.getenv("DB_PORT", "54329")),
        db_name=os.getenv("DB_DATABASE", "parttime_pipeline"),
        db_user=os.getenv("DB_USERNAME", "parttime"),
        db_password=os.getenv("DB_PASSWORD", "parttime"),
    )
