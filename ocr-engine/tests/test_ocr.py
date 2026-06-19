from fastapi.testclient import TestClient

from app.main import app


def test_ocr_fallback_without_gemini_key() -> None:
    client = TestClient(app)

    response = client.post("/ocr", json={"image_url": "https://example.com/receipt.jpg"})

    assert response.status_code == 200
    payload = response.json()
    assert payload["transactions"][0]["amount"] == 0
    assert payload["confidence"] == 0.1
