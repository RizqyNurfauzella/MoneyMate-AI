from datetime import date

from app.schemas.ocr import OcrRequest, OcrResponse, ReceiptItem, ReceiptTransaction
from app.services.gemini_vision_client import GeminiVisionClient


class OcrService:
    def __init__(self) -> None:
        self.vision = GeminiVisionClient()

    def scan(self, payload: OcrRequest) -> OcrResponse:
        result = self.vision.scan_receipt(str(payload.image_url), payload.locale)
        if result:
            return OcrResponse(**result)

        return OcrResponse(
            merchant=None,
            raw_text="Fallback OCR disabled because GEMINI_API_KEY is empty.",
            items=[
                ReceiptItem(name="Unknown receipt total", quantity=1, unit_price=None, total_price=0),
            ],
            transactions=[
                ReceiptTransaction(
                    amount=0,
                    description="Receipt image queued but not parsed. Configure GEMINI_API_KEY.",
                    category=None,
                    merchant=None,
                    transaction_date=date.today(),
                    confidence=0.1,
                )
            ],
            confidence=0.1,
        )
