# Monitoreo y Observabilidad

## Sentry (error tracking)

### Laravel (`apps/api-admin`)

```bash
composer require sentry/sentry-laravel
```

`config/sentry.php` se publica con `php artisan vendor:publish --tag=config`. Variables en `.env`:

```
SENTRY_LARAVEL_DSN=https://...@sentry.io/...
SENTRY_TRACES_SAMPLE_RATE=0.1
SENTRY_ENVIRONMENT=production
```

Errores 4xx NO se reportan (ruido). 5xx sí. Webhooks rechazados por firma inválida se reportan como `warning` (posible ataque).

### Nuxt (`apps/marketing` + `apps/app`)

```bash
npm install @sentry/vue @sentry/nuxt
```

Variables en `.env`:

```
NUXT_PUBLIC_SENTRY_DSN=https://...@sentry.io/...
SENTRY_AUTH_TOKEN=...   # para source maps en build
```

Configurar `nuxt.config.ts`:

```ts
modules: ['@sentry/nuxt'],
sentry: {
  dsn: process.env.NUXT_PUBLIC_SENTRY_DSN,
  environment: process.env.NODE_ENV,
  tracesSampleRate: 0.1,
},
```

## UptimeRobot (uptime monitoring)

Configurar monitors en https://uptimerobot.com/:

| Monitor | URL | Tipo | Intervalo |
|---|---|---|---|
| Marketing | `https://reina-pos.com/` | HTTP | 5 min |
| Marketing /api/config | `https://api.reina-pos.com/api/public/config` | HTTP | 5 min |
| Dashboard | `https://app.reina-pos.com/login` | HTTP keyword "Iniciar" | 5 min |
| Webhook Stripe | `https://api.reina-pos.com/api/webhooks/stripe` | HTTP POST (test event) | 5 min |

Alertar vía:
- Email al equipo
- Webhook a Slack `#reina-pos-alerts`
- SMS al super_admin on-call

## Logs

- Laravel: `LOG_CHANNEL=stderr` en producción (Railway captura).
- Nuxt: stdout/stderr vía nitro preset `node-server`.
- Centralizar con Datadog / Better Stack / Grafana Cloud si el volumen crece.

## Métricas de negocio

Las queries de `tracking_events` + `payments` + `licenses` dan el pulso del negocio. Próxima iteración: dashboard con Metabase o Grafana conectado a Postgres read-only.