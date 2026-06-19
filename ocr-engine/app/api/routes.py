from fastapi import APIRouter

from app.schemas.ocr import OcrRequest, OcrResponse
from app.services.ocr_service import OcrService

router = APIRouter()
service = OcrService()


@router.post("/ocr", response_model=OcrResponse)
def ocr(payload: OcrRequest) -> OcrResponse:
    return service.scan(payload)
