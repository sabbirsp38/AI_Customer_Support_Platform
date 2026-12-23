# AI Customer Support Platform

Multi-tenant AI support with RAG, a website chat widget, and human handoff. Product requirements are in [docs/requirements.md](docs/requirements.md).

This app is built on the SaaS Starter Kit for authentication, organizations, invitations and billing (FND-1).

## Stack

| Layer | Technology |
| --- | --- |
| Frontend | Next.js 16, TypeScript, Tailwind CSS, shadcn/ui |
| Backend | Laravel 13, Horizon queues, Reverb realtime |
| Data | PostgreSQL with pgvector, Redis, S3-compatible storage |
| AI | Provider-agnostic `LlmClient` and `EmbeddingClient`. Local default is a fake provider. |
| Widget | Isolated iframe plus `apps/widget` / `public/widget.js` |
| Testing | Pest, Vitest, Playwright |

## Local setup

Requirements: Docker, PHP 8.3+ with `pdo_pgsql`, Composer, Node.js 22. PostgreSQL 17 must have the `vector` extension.

```powershell
powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
```

```sh
sh scripts/setup.sh
```

If Docker is unavailable, start PostgreSQL with pgvector, create databases `support_platform` and `support_platform_testing`, then run migrations and seeders. Use `FILESYSTEM_DISK=local`, `QUEUE_CONNECTION=sync` and `CACHE_STORE=file` when Redis and object storage are not running.

Start the app:

```sh
cd apps/api && php artisan serve
cd apps/api && php artisan queue:work --tries=3 --backoff=10
cd apps/api && php artisan reverb:start
cd apps/web && npm run dev
```

| Service | Address |
| --- | --- |
| Web | http://localhost:3000 |
| API health | http://localhost:3000/api/v1/health |
| Widget demo | http://localhost:3000/demo |
| Mailpit | http://localhost:8025 |

Seeded accounts use `SEED_PASSWORD` (default `Password123!`):

| Email | Role |
| --- | --- |
| owner@example.com | Owner of Acme Inc |
| team-admin@example.com | Admin |
| agent@example.com | Agent |
| member@example.com | Member |

Acme is seeded with an **Acme Support** bot (`pk_acme_support_demo`) and FAQ knowledge for shipping, refunds, hours, tracking and international delivery. Open http://localhost:3000/demo to try the widget.

## AI providers

`LLM_PROVIDER=fake` works without an API key. For a real model set:

```
LLM_PROVIDER=openai
LLM_API_KEY=
LLM_MODEL=
EMBEDDING_MODEL=
EMBEDDING_DIM=
```

All model calls go through the client interfaces and are faked in tests.

## Evaluation

```sh
php eval/run.php
```

Keep at least 100 questions in `eval/questions.json`, including unanswerable and hostile prompts.

## Tests

```sh
cd apps/api && php vendor/bin/pest
cd apps/web && npm test
```

API tests use PostgreSQL database `support_platform_testing` with the `vector` extension.
