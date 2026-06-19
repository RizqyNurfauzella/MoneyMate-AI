from fastapi import FastAPI

from app.api.routes import router
from app.core.config import settings

app = FastAPI(
    title="MoneyMate OCR Engine",
    version="0.1.0",
    description="Vision service for receipt OCR and item extraction.",
)

app.include_router(router)


@app.get("/health")
def health() -> dict[str, str]:
    return {
        "service": "moneymate-ocr-engine",
        "status": "ok",
        "environment": settings.app_env,
    }
