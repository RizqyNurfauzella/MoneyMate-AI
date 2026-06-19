# Docker Notes

All services share the `moneymate` bridge network. Internal service URLs:

- Backend: `http://backend:8000`
- AI Engine: `http://ai-engine:5001`
- OCR Engine: `http://ocr-engine:5002`
- Dashboard: `http://dashboard:3000`
- PostgreSQL: `postgres:5432`
- Redis: `redis:6379`

Run everything:

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec backend php artisan migrate
```
