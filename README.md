# MoneyMate AI

MoneyMate AI adalah platform keuangan pribadi berbasis WhatsApp. MVP ini memakai Laravel sebagai API utama, FastAPI untuk AI/OCR, PostgreSQL untuk data utama, Redis untuk queue/cache, dan Next.js untuk dashboard admin.

## Tech Stack

- Backend: Laravel 12, PHP 8.4
- Database dan cache: PostgreSQL 16, Redis 7
- AI engine: Python 3.12, FastAPI, Gemini
- OCR engine: Python 3.12, FastAPI, Gemini Vision
- Dashboard admin: Next.js 16, Tailwind CSS
- Integrasi: Twilio/Meta WhatsApp Webhook, Google Sheets API
- Testing: Pest, PyTest
- API docs: Scramble/OpenAPI untuk Laravel, Swagger bawaan FastAPI

## Monorepo

```text
/backend      Laravel API, domain layer, queue jobs, migrations
/ai-engine    FastAPI NLP parser for text transactions
/ocr-engine   FastAPI receipt OCR service
/dashboard    Next.js admin console
/docs         Architecture, ERD, roadmap
/docker       Docker support files
```

## Architecture

```mermaid
graph TD
    A[WhatsApp] --> B[Webhook]
    B --> C[Laravel API]
    C --> D{Type?}
    D -->|Text| E[AI Engine :5001]
    D -->|Image| F[OCR Engine :5002]
    F --> E
    E --> G[PostgreSQL]
    C --> H[Redis Queue]
    H --> I[Workers: Sheets Sync, Excel Gen, WA Reply]
    C --> J[Next.js Admin :3000]
```

## Quick Start

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec backend php artisan migrate
```

Health checks:

```bash
curl http://localhost:8000/api/health
curl http://localhost:5001/health
curl http://localhost:5002/health
open http://localhost:3000
```

## Local Service URLs

- Dashboard: http://localhost:3000
- Laravel API: http://localhost:8000
- AI Engine: http://localhost:5001
- OCR Engine: http://localhost:5002
- PostgreSQL: localhost:5432
- Redis: localhost:6379

## Current MVP Foundation

- Docker Compose for all core services.
- Laravel API with Clean Architecture folders, repository interface, service layer, DTO, events, and queued jobs.
- PostgreSQL UUID schema for users, transactions, categories, merchants, wallets, receipts, OCR results, budgets, and AI insights.
- FastAPI AI service with `/parse-text`, Gemini integration wrapper, and fallback parser.
- FastAPI OCR service with `/ocr`, Gemini Vision wrapper, and safe fallback response.
- Next.js admin dashboard with backend health status.
- Dashboard was upgraded from the originally requested Next.js 14 line because the current npm audit fixes require a secure major version.
- Test bootstrap for Python services.

## Main Pipelines

Text expense:

```text
WhatsApp Webhook -> Laravel API -> ParseTextJob -> AI Engine /parse-text -> TransactionIngestionService -> PostgreSQL -> TransactionCreated
```

Receipt image:

```text
WhatsApp Webhook -> Laravel API -> ProcessOcrJob -> OCR Engine /ocr -> TransactionIngestionService -> PostgreSQL -> TransactionCreated
```

## Environment

Set `GEMINI_API_KEY` in `.env` to enable real AI parsing and OCR. Without it, the services return fallback output so local development still works.

WhatsApp and Google Sheets credentials are intentionally empty in `.env.example`. Add credentials before connecting production integrations:

```env
TWILIO_ACCOUNT_SID=
TWILIO_AUTH_TOKEN=
TWILIO_WHATSAPP_FROM=
META_WHATSAPP_TOKEN=
GOOGLE_SHEETS_ENABLED=true
GOOGLE_APPLICATION_CREDENTIALS=/var/secrets/google/service-account.json
GOOGLE_SHEETS_SPREADSHEET_ID=
GOOGLE_SHEETS_RANGE=Transactions!A:K
TWILIO_WEBHOOK_URL=
META_WHATSAPP_APP_SECRET=
WHATSAPP_VALIDATE_SIGNATURE=false
```

`TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, and `TWILIO_WHATSAPP_FROM` are required for asynchronous WhatsApp insight replies after queue jobs finish. Without them, Twilio can still receive the immediate TwiML acknowledgement, but MoneyMate cannot send the second interactive insight message.

### Google Sheets Sync

1. Create a Google Cloud service account and enable Google Sheets API.
2. Download the service account JSON as `docker/google/service-account.json`.
3. Create a Google Sheet, copy its spreadsheet ID from the URL, and share the sheet with the service account email as Editor.
4. Set these values in `.env`:

```env
GOOGLE_SHEETS_ENABLED=true
GOOGLE_APPLICATION_CREDENTIALS=/var/secrets/google/service-account.json
GOOGLE_SHEETS_SPREADSHEET_ID=your_spreadsheet_id
GOOGLE_SHEETS_RANGE=Transactions!A:K
```

5. Restart backend services:

```bash
docker compose up -d --build backend backend-worker
```

New transactions will be appended automatically. To push existing transactions to Sheets:

```bash
docker compose exec backend php artisan sheets:sync-existing --wa_id="whatsapp:+6289518302225"
```

### WhatsApp Webhook Security

For local sandbox testing, `WHATSAPP_VALIDATE_SIGNATURE=false` is convenient. For production, set it to `true` and configure at least one provider signature source:

```env
WHATSAPP_VALIDATE_SIGNATURE=true
TWILIO_AUTH_TOKEN=your_twilio_auth_token
TWILIO_WEBHOOK_URL=https://your-domain.example/api/webhooks/whatsapp
META_WHATSAPP_APP_SECRET=your_meta_app_secret
```

When enabled, unsigned or invalid webhook requests are rejected before they can hit queue jobs, Gemini, or Google Sheets.

## Testing

Python:

```bash
docker compose exec ai-engine pytest
docker compose exec ocr-engine pytest
```

Laravel:

```bash
docker compose exec backend composer test
```

Coverage target for production work is `>80%`. This scaffold includes test tooling and starter tests; feature coverage should grow with each domain slice.

## Production Notes

- Use managed PostgreSQL and Redis or hardened internal services.
- Replace `php artisan serve` with PHP-FPM plus Nginx for high traffic deployments.
- Store API keys in a secret manager, not plain `.env` files.
- Configure queue workers with supervisor or container orchestration restart policies.
- Add CI steps for PHPStan/Pint/Pest, Ruff/PyTest, Next lint/build, and Docker image builds.
- Build the dashboard with `docker compose build dashboard` or `npm run build` inside `/dashboard` before production deployment.

## Roadmap

See [docs/ROADMAP.md](docs/ROADMAP.md).
