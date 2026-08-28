# Reina POS

Sistema de punto de venta (POS) con **licencia de por vida**. SaaS-style app + panel admin + portal de onboarding. Construido con Laravel 10, Nuxt 3 (marketing SSR + dashboard SPA), Livewire y Pest.

![Tests](https://github.com/antonio22miskovic/reina-pos-web/actions/workflows/tests.yml/badge.svg)

## Estructura

```
reina-pos-web/
├── apps/
│   ├── api-admin/      Laravel 10 — API + Admin panel (Livewire)
│   ├── marketing/      Nuxt 3 SSR — landing pública
│   └── app/            Nuxt 3 SPA — dashboard usuario
├── public/             Assets compartidos (logos)
├── infra/              Runbook, monitoring, load tests, launch checklist
├── fases.md            Roadmap completo (Fases 0-9)
└── negocio.md          Business logic + spec original
```

## Quick start (dev local)

```bash
docker compose up -d postgres              # Postgres 16
cp .env.example .env                       # ya apunta a Postgres
php artisan key:generate
php artisan migrate --seed

cd apps/marketing && npm install && npm run dev     # → http://localhost:3000
cd apps/app       && npm install && npm run dev     # → http://localhost:3001
php artisan serve --host=0.0.0.0 --port=8000      # → http://localhost:8000
```

## Tests

```bash
php artisan test                                       # 199 Pest tests
cd apps/marketing && npx playwright test               # E2E landing
cd apps/app       && npx playwright test               # E2E dashboard
```

## Docs operativas

- [`infra/RUNBOOK.md`](infra/RUNBOOK.md) — Deploy a Railway, env vars, rollback
- [`infra/LAUNCH_CHECKLIST.md`](infra/LAUNCH_CHECKLIST.md) — Pre / día / post launch
- [`infra/MONITORING.md`](infra/MONITORING.md) — Sentry + UptimeRobot
- [`infra/load-tests/`](infra/load-tests/) — Scripts k6 (register, webhook)
- [`fases.md`](fases.md) — Roadmap de las 9 fases + estado actual
- [`negocio.md`](negocio.md) — Spec original del producto

## License

Privado — © Reina POS 2026.