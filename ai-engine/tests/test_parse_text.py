from fastapi.testclient import TestClient

from app.main import app


def test_parse_text_fallback_extracts_amount() -> None:
    client = TestClient(app)

    response = client.post("/parse-text", json={"text": "makan ayam di KFC 45rb"})

    assert response.status_code == 200
    payload = response.json()
    assert payload["amount"] == 45000
    assert payload["type"] == "expense"
    assert payload["category"] == "Food"
