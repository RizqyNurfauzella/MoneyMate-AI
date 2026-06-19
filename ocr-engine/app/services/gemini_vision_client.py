import json
import logging

import google.generativeai as genai
import requests

from app.core.config import settings

logger = logging.getLogger(__name__)


class GeminiVisionClient:
    def __init__(self) -> None:
        self.enabled = bool(settings.gemini_api_key)
        if self.enabled:
            genai.configure(api_key=settings.gemini_api_key)
            self.model = genai.GenerativeModel(settings.gemini_vision_model)
        else:
            self.model = None

    def scan_receipt(self, image_url: str, locale: str) -> dict | None:
        if not self.enabled or self.model is None:
            return None

        try:
            image = requests.get(image_url, timeout=20)
            image.raise_for_status()
            prompt = (
                "Read this receipt image and return strict JSON with keys: "
                "merchant, raw_text, items, transactions, confidence. "
                "Each item must include name, quantity, unit_price, total_price. "
                "transactions must be an array. Each transaction must include type "
                "as exactly 'income' or 'expense', amount, description, category, "
                "merchant, transaction_date as YYYY-MM-DD, confidence. "
                f"Locale: {locale}."
            )
            response = self.model.generate_content([
                prompt,
                {"mime_type": image.headers.get("content-type", "image/jpeg"), "data": image.content},
            ])
            content = response.text.strip().removeprefix("```json").removesuffix("```").strip()
            return json.loads(content)
        except Exception as exc:
            logger.exception("Gemini OCR failed: %s", exc)
            return None
