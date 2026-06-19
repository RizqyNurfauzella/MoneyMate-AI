from datetime import date

from app.schemas.ocr import OcrRequest, OcrResponse, ReceiptItem, ReceiptTransaction
from app.services.gemini_vision_client import GeminiVisionClient


class OcrService:
    def __init__(self) -> None:
        self.vision = GeminiVisionClient()

    def scan(self, payload: OcrRequest) -> OcrResponse:
        result = self.vision.scan_receipt(str(payload.image_url), payload.locale)
        if result:
            return OcrResponse(**self._normalize_result(result))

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

    def _normalize_result(self, result: dict) -> dict:
        merchant = result.get("merchant")
        items = [self._normalize_item(item) for item in self._as_list(result.get("items"))]
        transactions = self._as_list(result.get("transactions") or result.get("transaction"))

        if not transactions:
            transactions = [result]

        normalized_transactions = [
            self._normalize_transaction(transaction, merchant, result)
            for transaction in transactions
        ]

        return {
            "merchant": merchant,
            "raw_text": result.get("raw_text"),
            "items": items,
            "transactions": normalized_transactions,
            "confidence": float(result.get("confidence") or 0.7),
        }

    @staticmethod
    def _as_list(value) -> list:
        if value is None:
            return []
        if isinstance(value, list):
            return value
        return [value]

    @staticmethod
    def _normalize_item(item: dict) -> dict:
        total_price = item.get("total_price") or item.get("total") or item.get("price") or item.get("amount") or 0
        quantity = item.get("quantity") or item.get("qty") or 1

        return {
            "name": item.get("name") or item.get("description") or "Unknown item",
            "quantity": float(quantity),
            "unit_price": item.get("unit_price") or item.get("price") or total_price,
            "total_price": int(total_price),
        }

    def _normalize_transaction(self, transaction: dict, merchant: str | None, root: dict) -> dict:
        amount = (
            transaction.get("amount")
            or transaction.get("total")
            or transaction.get("grand_total")
            or root.get("amount")
            or root.get("total")
            or root.get("grand_total")
            or 0
        )

        return {
            "type": self._normalize_type(transaction.get("type")),
            "amount": int(amount),
            "description": transaction.get("description") or f"Receipt from {merchant or 'merchant'}",
            "category": transaction.get("category") or root.get("category"),
            "merchant": transaction.get("merchant") or merchant,
            "transaction_date": self._normalize_date(
                transaction.get("transaction_date") or transaction.get("date") or root.get("transaction_date") or root.get("date")
            ),
            "confidence": float(transaction.get("confidence") or root.get("confidence") or 0.7),
        }

    @staticmethod
    def _normalize_type(value: str | None) -> str:
        normalized = (value or "expense").strip().lower()
        if normalized in {"income", "credit", "inflow", "earning", "revenue", "deposit"}:
            return "income"
        return "expense"

    @staticmethod
    def _normalize_date(value: str | date | None) -> date:
        if isinstance(value, date):
            return value
        if isinstance(value, str):
            try:
                return date.fromisoformat(value)
            except ValueError:
                return date.today()
        return date.today()
