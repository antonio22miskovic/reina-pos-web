# Runbook — Deploy de Reina POS

## Railway — Setup inicial (una sola vez)

1. **Crear proyecto** en Railway.
2. **Provisionar servicios**:
   - **Postgres** plugin (variable `DATABASE_URL` auto-inyectada al servicio `api-admin`).
   - **Redis** plugin (variable `REDIS_URL`).
3. **Deploy 3 servicios** desde este repo:
   | Servicio | Root Directory | Build | Start |
   |---|---|---|---|
   | `api-admin` | `/` | Nixpacks | `php artisan serve --host=0.0.0.0 --port=$PORT` (Nixpacks usa `php artisan octane:start` o similar) |
   | `marketing` | `apps/marketing` | `npm install && npm run build` | `node .output/server/index.mjs` |
   | `app` | `apps/app` | `npm install && npm run build` | `PORT=$PORT node .output/server/index.mjs` |

4. **Variables de entorno** (ver `.env.example`).

5. **Custom domains**: `reina-pos.com` → marketing · `app.reina-pos.com` → app · `api.reina-pos.com` → api-admin.

## Variables de entorno críticas

### `api-admin`
```bash
APP_NAME=ReinaPOS
APP_ENV=production
APP_URL=https://api.reina-pos.com
APP_KEY=base64:...               # php artisan key:generate --show
LOG_CHANNEL=stderr

DB_CONNECTION=pgsql            # Usa $DATABASE_URL del plugin
REDIS_URL=...                   # Del plugin Redis

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=...
MAIL_PASSWORD=...               # App Password de Gmail

SANCTUM_STATEFUL_DOMAINS=app.reina-pos.com,reina-pos.com

REINA_LICENSE_SECRET=...        # 32+ chars aleatorios
REINA_DESKTOP_DOWNLOAD_URL=https://downloads.reina-pos.com/reina-pos-installer.exe
REINA_VIDEO_TUTORIAL_URL=https://www.youtube.com/watch?v=...
REINA_WHATSAPP_SUPPORT=https://wa.me/584140000000
REINA_INSTRUCTIONS_URL=https://docs.reina-pos.com

STRIPE_PUBLIC_KEY=pk_live_...
STRIPE_SECRET_KEY=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
BINANCE_PAY_KEY=...
BINANCE_PAY_SECRET=...
BINANCE_PAY_MERCHANT_ID=...

REINA_PAYMENTS_LIVE=true        # true sólo en prod
REINA_ADMIN_MAX_SUSPEND_DAYS=30
REINA_DOWNLOAD_TOKEN_TTL_HOURS=24

SENTRY_LARAVEL_DSN=https://...@sentry.io/...
```

### `marketing` y `app`
```bash
NUXT_PUBLIC_API_BASE=https://api.reina-pos.com
NODE_ENV=production
NUXT_PUBLIC_SENTRY_DSN=https://...@sentry.io/...
```

## Primer deploy

1. **Migraciones**: en el shell del servicio `api-admin`, ejecutar:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   ```
2. **Crear super_admin inicial**: 
   ```bash
   php artisan tinker
   >>> User::create(['name' => 'Admin', 'email' => 'admin@reina-pos.com', 'password' => bcrypt('CHANGE_ME'), 'role' => 'super_admin'])
   >>> $u->assignRole('super_admin')
   ```

## Cron / Workers

- Servicio adicional `worker` que ejecute `php artisan schedule:work`.
- O usar Railway Cron add-on si está disponible.

## Rollback

- Railway permite rollback a deploy anterior con un click en el dashboard.
- Si la migración tiene `down()`, ejecutar `php artisan migrate:rollback --step=N`.
- Los webhooks de Stripe/Binance son idempotentes — un rollback no los duplica.

## SSL / DNS

- Railway gestiona SSL automático para los custom domains.
- Configurar DNS:
  - `reina-pos.com` CNAME → Railway proxy del servicio marketing
  - `app.reina-pos.com` CNAME → Railway proxy del servicio app
  - `api.reina-pos.com` CNAME → Railway proxy del servicio api-admin

## Backups

- Railway Postgres tiene backups automáticos en plan Pro ($5/mes).
- Hacer un dump manual antes de cada deploy mayor:
  ```bash
  pg_dump $DATABASE_URL > backup-$(date +%Y%m%d).sql
  ```