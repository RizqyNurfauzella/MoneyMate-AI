from fastapi import FastAPI

from app.api.routes import router
from app.core.config import settings

app = FastAPI(
    title="MoneyMate AI Engine",
    version="0.1.0",
    description="NLP service for parsing WhatsApp finance commands and expense text.",
)

app.include_router(router)


@app.get("/health")
def health() -> dict[str, str]:
    return {
        "service": "moneymate-ai-engine",
        "status": "ok",
        "environment": settings.app_env,
    }
