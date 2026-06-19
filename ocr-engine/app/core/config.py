from functools import lru_cache

from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    app_env: str = "local"
    gemini_api_key: str | None = None
    gemini_vision_model: str = "gemini-1.5-flash"
    ai_engine_url: str = "http://ai-engine:5001"

    model_config = SettingsConfigDict(env_file=".env", env_file_encoding="utf-8")


@lru_cache
def get_settings() -> Settings:
    return Settings()


settings = get_settings()
