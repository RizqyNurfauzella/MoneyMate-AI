import re
from datetime import date, timedelta

from app.schemas.parse import (
    ParseTextRequest,
    ParsedTransactionResponse,
    ParsedTransactionsBatchResponse,
)
from app.services.gemini_client import GeminiClient


class TextParserService:
    def __init__(self) -> None:
        self.gemini = GeminiClient()

    def parse(self, payload: ParseTextRequest) -> ParsedTransactionResponse:
        ai_result = self.gemini.parse_transaction(payload.text, payload.locale)
        if ai_result:
            description = self._clean_description(
                ai_result.get("description") or payload.text,
                int(ai_result.get("amount", 0)),
            )
            return ParsedTransactionResponse(
                type=self._normalize_type(ai_result.get("type")),
                amount=int(ai_result.get("amount", 0)),
                description=description,
                category=ai_result.get("category") or self._guess_category(payload.text.lower()),
                merchant=ai_result.get("merchant") or self._guess_merchant(payload.text),
                transaction_date=self._date_from_text_or_ai(payload.text, ai_result.get("transaction_date")),
                confidence=float(ai_result.get("confidence", 0.8)),
                raw=ai_result,
            )

        return self._fallback_parse(payload.text)

    def parse_many(self, payload: ParseTextRequest) -> ParsedTransactionsBatchResponse:
        transactions = []
        for line in self._split_transaction_lines(payload.text):
            transactions.append(self.parse(ParseTextRequest(text=line, locale=payload.locale)))

        return ParsedTransactionsBatchResponse(transactions=transactions)

    def _fallback_parse(self, text: str) -> ParsedTransactionResponse:
        lowered = text.lower()
        amount = self._extract_amount(lowered)
        tx_type = "income" if any(word in lowered for word in ["gaji", "income", "masuk", "terima"]) else "expense"
        category = self._guess_category(lowered)
        merchant = self._guess_merchant(text)

        return ParsedTransactionResponse(
            type=tx_type,
            amount=amount,
            description=self._clean_description(text, amount),
            category=category,
            merchant=merchant,
            transaction_date=self._extract_date(lowered),
            confidence=0.45,
            raw={"parser": "fallback", "text": text},
        )

    @staticmethod
    def _split_transaction_lines(text: str) -> list[str]:
        lines = [line.strip(" -\t") for line in text.splitlines()]
        return [line for line in lines if line]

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

    @classmethod
    def _date_from_text_or_ai(cls, text: str, ai_value: str | date | None) -> date:
        lowered = text.lower()
        if cls._has_date_hint(lowered):
            return cls._extract_date(lowered)

        return cls._normalize_date(ai_value)

    @staticmethod
    def _has_date_hint(text: str) -> bool:
        if any(word in text for word in ["hari ini", "today", "kemarin", "yesterday", "besok", "tomorrow"]):
            return True

        month_pattern = (
            "januari|februari|maret|april|mei|juni|juli|agustus|"
            "september|oktober|november|desember"
        )
        return re.search(rf"(?:tanggal|tgl)?\s*\d{{1,2}}\s+({month_pattern})(?:\s+\d{{4}})?", text) is not None

    @staticmethod
    def _extract_amount(text: str) -> int:
        candidates = []
        for match in re.finditer(r"(?:rp\s*)?([0-9][0-9\.\,]*)(?:\s*(rb|ribu|k)\b)?", text):
            prefix = text[max(0, match.start() - 12):match.start()]
            suffix = text[match.end():match.end() + 12]
            if re.search(r"(tanggal|tgl|date)\s*$", prefix) or re.match(r"\s*(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)\b", suffix):
                continue

            token = match.group(1).replace(".", "").replace(",", "")
            amount = int(token)
            if match.group(2):
                amount *= 1000
            candidates.append(amount)

        if not candidates:
            return 0

        return max(candidates)

    @staticmethod
    def _extract_date(text: str) -> date:
        if "kemarin" in text or "yesterday" in text:
            return date.today() - timedelta(days=1)
        if "besok" in text or "tomorrow" in text:
            return date.today() + timedelta(days=1)

        month_names = {
            "januari": 1,
            "februari": 2,
            "maret": 3,
            "april": 4,
            "mei": 5,
            "juni": 6,
            "juli": 7,
            "agustus": 8,
            "september": 9,
            "oktober": 10,
            "november": 11,
            "desember": 12,
        }
        month_pattern = "|".join(month_names.keys())
        match = re.search(rf"(?:tanggal|tgl)?\s*(\d{{1,2}})\s+({month_pattern})(?:\s+(\d{{4}}))?", text)
        if match:
            year = int(match.group(3) or date.today().year)
            return date(year, month_names[match.group(2)], int(match.group(1)))

        return date.today()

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

    @staticmethod
    def _clean_description(text: str, amount: int) -> str:
        description = text
        if amount > 0:
            amount_pattern = f"{amount:,}".replace(",", r"[.,]?")
            description = re.sub(rf"\b(?:rp\s*)?{amount_pattern}\s*(?:rb|ribu|k)?\b", "", description, flags=re.IGNORECASE)

        description = re.sub(r"\b(?:hari ini|today|kemarin|yesterday|besok|tomorrow)\b", "", description, flags=re.IGNORECASE)
        description = re.sub(
            r"\b(?:tanggal|tgl)\s+\d{1,2}\s+(?:januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)(?:\s+\d{4})?\b",
            "",
            description,
            flags=re.IGNORECASE,
        )
        description = re.sub(r"\s{2,}", " ", description)
        return description.strip(" -,.") or text.strip()
