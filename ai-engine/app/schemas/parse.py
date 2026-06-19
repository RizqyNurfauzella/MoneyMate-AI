from datetime import date
from typing import Literal

from pydantic import BaseModel, Field


class ParseTextRequest(BaseModel):
    text: str = Field(min_length=1)
    locale: str = "id-ID"


class ParsedTransactionResponse(BaseModel):
    type: Literal["income", "expense"] = "expense"
    amount: int = Field(ge=0)
    description: str | None = None
    category: str | None = None
    merchant: str | None = None
    transaction_date: date
    confidence: float = Field(default=0.5, ge=0, le=1)
    raw: dict = Field(default_factory=dict)


class ParsedTransactionsBatchResponse(BaseModel):
    transactions: list[ParsedTransactionResponse] = Field(default_factory=list)
