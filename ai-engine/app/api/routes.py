from fastapi import APIRouter

from app.schemas.parse import ParseTextRequest, ParsedTransactionResponse
from app.services.text_parser import TextParserService

router = APIRouter()
parser = TextParserService()


@router.post("/parse-text", response_model=ParsedTransactionResponse)
def parse_text(payload: ParseTextRequest) -> ParsedTransactionResponse:
    return parser.parse(payload)
