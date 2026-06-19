# Architecture

MoneyMate AI follows a service-oriented monorepo with Laravel as the orchestration layer.

## Runtime Flow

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

## Backend Boundaries

- `app/Domain`: business contracts and domain concepts.
- `app/Application`: DTOs and use-case services.
- `app/Infrastructure`: Eloquent repositories and external service clients.
- `app/Jobs`: queued workloads.
- `app/Events`: event-driven integration points.
- `app/Http`: transport adapters.

## External API Policy

Every external API call must:

- Be wrapped in `try/catch`.
- Log technical details server-side.
- Return or trigger a friendly user-facing error.
- Have timeout settings.
- Be covered by integration or contract tests before production release.

## Service Ports

- Dashboard: `3000`
- Backend: `8000`
- AI Engine: `5001`
- OCR Engine: `5002`
- PostgreSQL: `5432`
- Redis: `6379`
