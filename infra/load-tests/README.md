# Tests de carga con k6

Instalar k6: https://k6.io/docs/getting-started/installation/

## Scripts disponibles

### 1. `register-and-order.js`
Smoke del flujo crítico del usuario: register + create-order (lifetime).

```bash
k6 run --vus 10 --duration 30s infra/load-tests/register-and-order.js
```

**SLOs**:
- p95 < 800ms (register)
- Tasa de error < 1%

### 2. `stripe-webhook.js`
Carga del endpoint público de webhook. Firma cada request con HMAC-SHA256.

```bash
STRIPE_WEBHOOK_SECRET=whsec_test_super_secret k6 run --vus 20 --duration 30s infra/load-tests/stripe-webhook.js
```

**SLOs**:
- p95 < 200ms
- Tasa de error < 5% (incluye 401 por firma inválida si se rota el secret en runtime)

## Variables de entorno

| Variable | Default | Descripción |
|---|---|---|
| `BASE_URL` | `http://127.0.0.1:8002` | URL del backend Laravel |
| `STRIPE_WEBHOOK_SECRET` | `whsec_test_super_secret` | Secret compartido con el backend |

## Pre-requisitos

1. Backend Laravel corriendo en :8002 (con DB de prueba poblada).
2. Stripe en test mode (o feature flag `REINA_PAYMENTS_LIVE=false`).
3. ~100 registros pre-creados para evitar duplicados en `register`.

## Resultados esperados

Para `register-and-order.js`:
- ~300 req/s en hardware modesto (RPS depende del server).
- p95 latencia < 800ms con DB indexada.

Si los SLOs no se cumplen:
- Verificar índices en `users(email)`, `orders(idempotency_key)`.
- Revisar `php artisan optimize` y opcache.
- Considerar Redis cache para `plans` lookup.