from fastapi.testclient import TestClient

from app.api import routes
from app.main import app


def test_parse_text_fallback_extracts_amount(monkeypatch) -> None:
    monkeypatch.setattr(routes.parser.gemini, "parse_transaction", lambda text, locale: None)
    client = TestClient(app)

    response = client.post("/parse-text", json={"text": "makan ayam di KFC 45rb"})

    assert response.status_code == 200
    payload = response.json()
    assert payload["amount"] == 45000
    assert payload["type"] == "expense"
    assert payload["category"] == "Food"


def test_parse_text_batch_splits_multiline_transactions(monkeypatch) -> None:
    monkeypatch.setattr(routes.parser.gemini, "parse_transaction", lambda text, locale: None)
    client = TestClient(app)

    response = client.post(
        "/parse-text-batch",
        json={
            "text": "beli bensin 50000 hari ini\n"
            "gaji kantor 7000000 tanggal 19 juni\n"
            "bayar listrik 350000 kemarin"
        },
    )

    assert response.status_code == 200
    transactions = response.json()["transactions"]
    assert len(transactions) == 3
    assert transactions[0]["amount"] == 50000
    assert transactions[0]["description"] == "beli bensin"
    assert transactions[1]["type"] == "income"
    assert transactions[1]["amount"] == 7000000
    assert transactions[1]["description"] == "gaji kantor"
    assert transactions[2]["amount"] == 350000
    assert transactions[2]["description"] == "bayar listrik"
