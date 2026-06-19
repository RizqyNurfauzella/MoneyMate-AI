from datetime import date
from typing import Literal

from pydantic import BaseModel, Field, HttpUrl


class OcrRequest(BaseModel):
    image_url: HttpUrl
    locale: str = "id-ID"


class ReceiptItem(BaseModel):
    name: str
    quantity: float = 1
    unit_price: int | None = None
    total_price: int


class ReceiptTransaction(BaseModel):
    type: Literal["income", "expense"] = "expense"
    amount: int = Field(ge=0)
    description: str | None = None
    category: str | None = None
    merchant: str | None = None
    transaction_date: date
    confidence: float = Field(default=0.5, ge=0, le=1)


class OcrResponse(BaseModel):
    merchant: str | None = None
    raw_text: str | None = None
    items: list[ReceiptItem] = Field(default_factory=list)
    transactions: list[ReceiptTransaction] = Field(default_factory=list)
    confidence: float = Field(default=0.5, ge=0, le=1)
