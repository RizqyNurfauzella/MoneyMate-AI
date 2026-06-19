import re
from datetime import date

from app.schemas.parse import ParseTextRequest, ParsedTransactionResponse
from app.services.gemini_client import GeminiClient


class TextParserService:
    def __init__(self) -> None:
        self.gemini = GeminiClient()

    def parse(self, payload: ParseTextRequest) -> ParsedTransactionResponse:
        ai_result = self.gemini.parse_transaction(payload.text, payload.locale)
        if ai_result:
            return ParsedTransactionResponse(
                type=ai_result.get("type", "expense"),
                amount=int(ai_result.get("amount", 0)),
                description=ai_result.get("description"),
                category=ai_result.get("category"),
                merchant=ai_result.get("merchant"),
                transaction_date=ai_result.get("transaction_date", date.today()),
                confidence=float(ai_result.get("confidence", 0.8)),
                raw=ai_result,
            )

        return self._fallback_parse(payload.text)

    def _fallback_parse(self, text: str) -> ParsedTransactionResponse:
        lowered = text.lower()
        amount = self._extract_amount(lowered)
        tx_type = "income" if any(word in lowered for word in ["gaji", "income", "masuk", "terima"]) else "expense"
        category = self._guess_category(lowered)
        merchant = self._guess_merchant(text)

        return ParsedTransactionResponse(
            type=tx_type,
            amount=amount,
            description=text,
            category=category,
            merchant=merchant,
            transaction_date=date.today(),
            confidence=0.45,
            raw={"parser": "fallback", "text": text},
        )

    @staticmethod
    def _extract_amount(text: str) -> int:
        matches = re.findall(r"(?:rp\s*)?([0-9][0-9\.\,]*)\s*(?:rb|ribu|k)?", text)
        if not matches:
            return 0

        token = matches[-1].replace(".", "").replace(",", "")
        amount = int(token)
        if re.search(rf"{re.escape(matches[-1])}\s*(rb|ribu|k)\b", text):
            amount *= 1000

        return amount

    @staticmethod
    def _guess_category(text: str) -> str | None:
        rules = {
            "Food": ["makan", "kopi", "resto", "ayam", "nasi", "gofood", "grabfood"],
            "Transport": ["gojek", "grab", "bensin", "parkir", "tol"],
            "Shopping": ["shopee", "tokopedia", "belanja"],
            "Bills": ["listrik", "internet", "pulsa", "tagihan"],
            "Salary": ["gaji", "salary"],
        }
        for category, keywords in rules.items():
            if any(keyword in text for keyword in keywords):
                return category
        return None

    @staticmethod
    def _guess_merchant(text: str) -> str | None:
        words = [word.strip(",. ") for word in text.split()]
        for index, word in enumerate(words):
            if word.lower() in {"di", "ke", "from", "at"} and index + 1 < len(words):
                return words[index + 1]
        return None
