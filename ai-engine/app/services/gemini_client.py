import json
import logging

import google.generativeai as genai

from app.core.config import settings

logger = logging.getLogger(__name__)


class GeminiClient:
    def __init__(self) -> None:
        self.enabled = bool(settings.gemini_api_key)
        if self.enabled:
            genai.configure(api_key=settings.gemini_api_key)
            self.model = genai.GenerativeModel(settings.gemini_model)
        else:
            self.model = None

    def parse_transaction(self, text: str, locale: str) -> dict | None:
        if not self.enabled or self.model is None:
            return None

        prompt = (
            "Extract one personal finance transaction from this message. "
            "Return strict JSON with keys: type, amount, description, category, "
            "merchant, transaction_date, confidence. The type value must be exactly "
            "'income' or 'expense'. Locale: "
            f"{locale}. Message: {text}"
        )

        try:
            response = self.model.generate_content(prompt)
            content = response.text.strip().removeprefix("```json").removesuffix("```").strip()
            return json.loads(content)
        except Exception as exc:
            logger.exception("Gemini text parsing failed: %s", exc)
            return None
