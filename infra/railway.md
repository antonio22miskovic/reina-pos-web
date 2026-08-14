# Railway — Reina POS

Proyecto Railway con **3 servicios** declarados:

| Servicio      | Root           | Comando de build              | Comando de start                          | Dominio público |
|---------------|----------------|-------------------------------|-------------------------------------------|-----------------|
| `api-admin`   | `/`            | Nixpacks (Laravel detectado)  | `php artisan serve --host=0.0.0.0 --port=$PORT` (Nixpacks lo sobreescribe con `php-fpm` + nginx) | sí |
| `marketing`   | `apps/marketing` | `npm install && npm run build` | `node .output/server/index.mjs`         | sí |
| `app`         | `apps/app`     | `npm install && npm run build` | `node .output/server/index.mjs`          | sí |

## Plugins Railway requeridos

- **Postgres** (variable `DATABASE_URL` auto-inyectada al servicio `api-admin`).
- **Redis** (auto-inyectada como `REDIS_URL`).

## Variables de entorno por servicio

### `api-admin`
Las estándar de Laravel (`APP_KEY`, `APP_URL`, `APP_ENV=production`, `LOG_CHANNEL=stderr`, `SESSION_DRIVER=cookie`...) + las de `config/reina.php`:
```
REINA_LICENSE_SECRET=
REINA_DESKTOP_DOWNLOAD_URL=
REINA_TRIAL_DURATION_DAYS=30
REINA_MANUAL_PAYMENT_EXPIRATION_HOURS=48
REINA_PM_BANK=
REINA_PM_PHONE=
REINA_PM_ID=
REINA_PM_HOLDER=
REINA_ZELLE_EMAIL=
REINA_ZELLE_HOLDER=
STRIPE_PUBLIC_KEY=
STRIPE_SECRET_KEY=
STRIPE_WEBHOOK_SECRET=
BINANCE_PAY_KEY=
BINANCE_PAY_SECRET=
BINANCE_PAY_MERCHANT_ID=
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=soporte@reina-pos.com
MAIL_FROM_NAME="Reina POS"
SANCTUM_STATEFUL_DOMAINS=reina-pos.com,www.reina-pos.com
```

### `marketing` y `app`
```
NUXT_PUBLIC_API_BASE=https://api.reina-pos.com
NODE_ENV=production
```

## Despliegues

1. Conectar el repo de GitHub al proyecto Railway.
2. Crear los 3 servicios apuntando a su `Root Directory` correspondiente.
3. Crear plugins Postgres y Redis en el mismo proyecto.
4. Vincular `DATABASE_URL` y `REDIS_URL` al servicio `api-admin`.
5. Primer deploy: ejecutar `php artisan migrate --force` desde la consola del servicio `api-admin`.
6. Configurar dominios personalizados en Railway → cada servicio recibe el subdominio que corresponda.

## Cron / Workers
- Añadir un servicio adicional `worker` (Nixpacks) que ejecute `php artisan schedule:work` para expirar pagos manuales y emitir emails de onboarding.
- O habilitar Railway Cron si está disponible en el plan.