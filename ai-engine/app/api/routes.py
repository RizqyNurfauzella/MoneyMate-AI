from fastapi import APIRouter

from app.schemas.parse import (
    ParseTextRequest,
    ParsedTransactionResponse,
    ParsedTransactionsBatchResponse,
)
from app.services.text_parser import TextParserService

router = APIRouter()
parser = TextParserService()


@router.post("/parse-text", response_model=ParsedTransactionResponse)
def parse_text(payload: ParseTextRequest) -> ParsedTransactionResponse:
    return parser.parse(payload)


@router.post("/parse-text-batch", response_model=ParsedTransactionsBatchResponse)
def parse_text_batch(payload: ParseTextRequest) -> ParsedTransactionsBatchResponse:
    return parser.parse_many(payload)
