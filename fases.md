# 🗺️ Roadmap de Desarrollo: Reina POS

Documento vivo. Cada fase debe completarse al 100 % (incluido su Unit Test) antes de pasar a la siguiente. El agente `laravel-architect` se encarga de validar el cumplimiento de la skill `laravel-architecture` en cada entrega.

---

## 🧱 Decisiones de Arquitectura

| Tema | Decisión |
|---|---|
| **Frontend público (landing)** | Nuxt 3 SSR — `@nuxt/image`, `@vueuse/motion`, `GSAP`. |
| **Frontend autenticado (dashboard/billing)** | Nuxt 3 SPA — consume la API con Sanctum tokens. |
| **Frontend admin** | Laravel + Livewire sobre Breeze (rutas `/admin/*`). |
| **Backend** | Laravel 11 — `apps/api-admin` (API + admin en el mismo proyecto). |
| **Base de datos** | Postgres (Railway plugin). |
| **Auth API** | Laravel Sanctum (tokens personales). |
| **Roles** | Spatie Laravel Permission. |
| **2FA admin** | `pragmarx/google2fa-laravel`. |
| **Cola / Jobs** | Redis (Railway) para webhooks, emails, expiraciones. |
| **Mail** | Gmail SMTP vía `MAIL_MAILER=smtp` (App Password). Migrar a Resend si crece. |
| **Storage** | Sin S3. Comprobantes manuales = solo texto. Assets/CDN: Nuxt Image local. |
| **Software desktop** | Externo. Esta web sólo emite `*_key` + magic link de descarga. |
| **Tracking** | 100 % interno: tabla `tracking_events` + middleware + dashboard en admin. |
| **Pagos auto** | Stripe + Binance Pay (webhooks firmados e idempotentes). |
| **Pagos manuales** | Pago Móvil (VE) + Zelle — solo texto (referencia, monto, teléfono, email). |
| **Idioma** | Español único. Sin i18n por ahora. |
| **Modelo de licencias** | 1 usuario = 1 licencia activa (la nueva sobrescribe a la anterior). |
| **Hosting** | Railway — 3 servicios (`api-admin`, `marketing`, `app`). |

---

## 📐 Estructura del Monorepo

```
reina-pos-web/
├── apps/
│   ├── api-admin/        # Laravel 11 (API + Admin). Breeze ya instalado.
│   │   ├── app/
│   │   │   ├── Actions/
│   │   │   │   ├── Licensing/
│   │   │   │   │   ├── IssueTrialLicenseAction.php
│   │   │   │   │   ├── IssueLifetimeLicenseAction.php
│   │   │   │   │   ├── RevokeLicenseAction.php
│   │   │   │   │   └── ExtendTrialAction.php
│   │   │   │   ├── Payments/
│   │   │   │   │   ├── CreateOrderAction.php
│   │   │   │   │   ├── SubmitManualPaymentAction.php
│   │   │   │   │   ├── CreateStripeIntentAction.php
│   │   │   │   │   ├── CreateBinanceOrderAction.php
│   │   │   │   │   ├── ApprovePaymentAction.php
│   │   │   │   │   └── RejectPaymentAction.php
│   │   │   │   ├── Users/
│   │   │   │   │   └── RegisterUserAction.php
│   │   │   │   └── Tracking/
│   │   │   │       └── RecordFunnelEventAction.php
│   │   │   ├── Http/
│   │   │   │   ├── Controllers/
│   │   │   │   │   └── Api/   (AuthController, PlanController, OrderController, PaymentController, LicenseController, WebhookController)
│   │   │   │   └── Middleware/
│   │   │   │       ├── EnsureLicense.php
│   │   │   │       ├── IdempotencyKey.php
│   │   │   │       └── TrackFunnelEvent.php
│   │   │   ├── Livewire/Admin/   (Dashboard, Users, Licenses, Orders, Payments, Transactions, Audit)
│   │   │   ├── Models/           (User, License, Plan, Order, Payment, Transaction, WebhookEvent, AuditLog, TrackingEvent)
│   │   │   └── Notifications/    (TrialIssued, PaymentApproved, PaymentRejected, LicenseIssued)
│   │   ├── routes/
│   │   │   ├── api.php
│   │   │   ├── admin.php
│   │   │   └── webhooks.php
│   │   ├── database/migrations/
│   │   └── tests/Unit/Actions/
│   ├── marketing/        # Nuxt 3 SSR — landing pública
│   └── app/              # Nuxt 3 SPA — dashboard post-login
├── packages/
│   └── shared-types/     # tipos TS compartidos marketing ↔ app
├── infra/
│   ├── railway.toml
│   └── docker/
├── negocio.md
├── fases.md              # este archivo
└── .opencode/
```

---

## 📝 Copy Bank (Marketing en Español)

| Slot | Texto |
|---|---|
| **Tagline** | *El POS que tu negocio necesita para escalar sin perder el control.* |
| **Hero headline** | *Cobra en 3 segundos. Inventario exacto al instante. Reportes que sí te dicen cuánto ganaste hoy.* |
| **Hero sub** | *Software de punto de venta con licencia de por vida. Sin suscripciones, sin sorpresas.* |
| **Pain** | *Perdés tiempo contando lo que ya vendiste. Tu caja se queda lenta cuando más la necesitás. Y nunca sabés cuánto ganaste hasta que es tarde.* |
| **Solution** | *Reina POS corre local en tu equipo: caja instantánea, inventario sincronizado y reportes en vivo.* |
| **CTA principal** | **Quiero mis 30 días gratis** |
| **CTA secundario** | **Comprar licencia de por vida** |
| **Pricing microcopy** | *Pago único. Sin suscripción. Para siempre.* |
| **Pricing ancla** | *Pagás una vez lo que otras herramientas te cobran en 3 meses.* |
| **Garantía** | *30 días de prueba. Si no te sirve, te devolvemos el tiempo.* |
| **CTA post-compra** | *Tu licencia está lista. Descargá Reina POS y empezá a cobrar.* |

---

## ✅ Convenciones obligatorias en todo el código

- **Código**: identificadores, archivos, tablas, DTOs en **inglés**.
- **Comentarios**: PHPDoc y notas de lógica en **español**.
- **Acciones**: una sola clase `Action` por operación de negocio, método público único `execute()`.
- **Transacciones**: `DB::transaction()` para cualquier mutación que toque ≥ 1 fila o ≥ 1 modelo.
- **Excepciones**: `DomainException` o subclases específicas por regla violada.
- **API**: trait `App\Traits\ApiResponseTrait` en todos los `Api/*Controller` — respuesta estándar:
  - éxito → `{ success: true, message, data, errors: null }`
  - error → `{ success: false, message, data: null, errors }`
- **Tests**: cada Action tiene su `tests/Unit/Actions/{Domain}/{ActionName}Test.php` cubriendo happy path + cada excepción de dominio. El test debe pasar antes de cerrar la fase.
- **Auditoría**: cada acción admin sensible (aprobar pago, revocar licencia, extender trial) escribe en `audit_logs` vía observer.

---

# 🗓️ FASES

---

## **FASE 0 — Foundation & Design System**

**Objetivo**: sentar las bases para que las 9 fases siguientes se construyan sin fricción.

### Entregables verificables
- Monorepo con 3 subproyectos esqueleto (Laravel existente + Nuxt marketing + Nuxt app) corriendo local.
- Identidad Reina documentada (logo placeholder, paleta, tipografía).
- Tokens de Tailwind compartidos.
- Postgres provisionado en Railway + migraciones base ejecutadas.
- Servicio `api-admin` desplegado en Railway respondiendo `/up`.
- Convenciones de commit + branch model (`main` protegido, `feat/*`, `fix/*`).
- Seeders iniciales: 1 super admin, 2 planes (`trial`, `lifetime`), precios.

### Archivos clave
- `apps/api-admin/config/reina.php` — archivo de configuración con constantes de marca.
- `apps/api-admin/tailwind.config.js` — paleta + tipografía.
- `apps/marketing/nuxt.config.ts` — SSR + módulos.
- `apps/app/nuxt.config.ts` — SPA mode.
- `infra/railway.toml` — servicios declarados.
- `apps/api-admin/database/migrations/`: `users` (con `role`), `plans`, `licenses`, `orders`, `payments`, `transactions`, `webhook_events`, `audit_logs`, `tracking_events`, `personal_access_tokens`.

### Migraciones de esta fase
1. `users` extendida: `role` (enum), `two_factor_secret`, `two_factor_confirmed_at`, `last_login_at`.
2. `plans`: `id`, `code` (`trial`, `lifetime`), `name`, `price_cents`, `currency` (`USD`), `duration_days` (NULL para lifetime), `active`.
3. `licenses`: `id`, `user_id`, `plan_id`, `key` (unique, firmado HS256), `status` (`active`, `expired`, `revoked`, `lifetime`), `issued_at`, `expires_at` (nullable), `machine_fingerprint` (nullable, la setea el desktop), `revoked_at`, `revoked_reason`.
4. `orders`: `id`, `user_id`, `plan_id`, `amount_cents`, `currency`, `status` (`pending`, `paid`, `rejected`, `expired`), `idempotency_key` (unique), `created_at`, `paid_at`.
5. `payments`: `id`, `order_id`, `gateway` (`stripe`, `binance`, `pago_movil`, `zelle`), `status` (`pending`, `pending_review`, `paid`, `rejected`, `expired`), `reference` (texto), `sender_email` (nullable), `sender_phone` (nullable), `amount_cents`, `currency`, `expires_at` (para manuales), `reviewed_by` (FK users), `reviewed_at`, `review_note`, `gateway_payload` (jsonb).
6. `transactions`: `id`, `payment_id`, `user_id`, `type` (`charge`, `refund`), `amount_cents`, `currency`, `gateway`, `gateway_tx_id`.
7. `webhook_events`: `id`, `gateway`, `event_id` (unique por gateway), `payload` (jsonb), `processed_at`, `result`.
8. `audit_logs`: `id`, `actor_id`, `action`, `target_type`, `target_id`, `before` (jsonb), `after` (jsonb), `ip`, `created_at`.
9. `tracking_events`: `id`, `user_id` (nullable), `anonymous_id` (cookie), `event_name`, `properties` (jsonb), `url`, `referrer`, `created_at`.

### Criterio de done
- `php artisan migrate:fresh --seed` corre limpio.
- `php artisan test` pasa con un test placeholder.
- `npm run dev` levanta los 3 proyectos en paralelo sin errores.
- `railway up` (o PR deploy) levanta `api-admin` con `/up` verde.

---

## **FASE 1 — Landing de Conversión (Nuxt 3 SSR)**

**Objetivo**: una landing que convierta visitantes en registros o compras. SEO y performance de primer nivel.

### Entregables verificables
- `/`, `/precios`, `/gracias`, `/legal/terminos`, `/legal/privacidad`, `/blog` (placeholder).
- Lighthouse mobile ≥ 90 (performance, accessibility, best practices, SEO).
- Schema.org `Product` y `FAQPage` válidos (verificable con Google Rich Results Test).
- OG images generadas dinámicamente por ruta.
- Tracking interno activo (eventos `page_view`, `cta_click`, `pricing_view`, `scroll_depth_25/50/75/100`).

### Archivos clave
- `apps/marketing/pages/index.vue` — Hero con split-text reveal.
- `apps/marketing/pages/precios.vue` — Pricing Trial vs Lifetime con highlight visual.
- `apps/marketing/pages/gracias.vue` — Confirmación post-compra o post-trial.
- `apps/marketing/components/`: `HeroSection.vue`, `PainSolution.vue`, `DemoInteractive.vue` (video autoplay-loop-muted), `FeaturesGrid.vue`, `PricingTable.vue`, `TestimonialsCarousel.vue`, `FaqAccordion.vue`, `CtaFinal.vue`, `StickyHeader.vue`.
- `apps/marketing/composables/useTracking.ts` — envía a `POST /api/tracking/events` del Laravel.
- `apps/marketing/server/api/tracking.post.ts` — proxy al backend.
- `apps/marketing/nuxt.config.ts` — meta module, image module, schema.org module.

### Criterio de done
- Lighthouse ≥ 90 mobile.
- Schema.org valida sin errores.
- Eventos de tracking visibles en `tracking_events` al navegar.
- Sin errores en consola ni warnings de hidratación.

---

## **FASE 2 — Auth + Trial Engine**

**Objetivo**: el usuario se registra, recibe su `trial_key` de 30 días y empieza a usar el sistema.

### Entregables verificables
- Registro y login vía API Sanctum.
- Endpoint `POST /api/auth/register` → emite token + dispara `IssueTrialLicenseAction`.
- Endpoint `POST /api/auth/login` → emite token.
- Endpoint `GET /api/me` → devuelve usuario + licencia activa.
- Email "Bienvenida + tu trial_key" enviado por Gmail SMTP.
- Middleware `EnsureLicense` que rechaza requests a rutas protegidas si la licencia está expirada/revocada.
- En `apps/app`: pantallas de registro, login y "Mi licencia" con la key visible + botón "copiar".

### Archivos clave
- `apps/api-admin/app/Http/Controllers/Api/AuthController.php` — usa `ApiResponseTrait`.
- `apps/api-admin/app/Http/Controllers/Api/LicenseController.php` — `me()`.
- `apps/api-admin/app/Actions/Users/RegisterUserAction.php`.
- `apps/api-admin/app/Actions/Licensing/IssueTrialLicenseAction.php` — núcleo de la fase.
- `apps/api-admin/app/Notifications/TrialIssuedNotification.php` — Mailable con la key + magic link de descarga del `.exe`.
- `apps/api-admin/app/Http/Middleware/EnsureLicense.php`.
- `apps/api-admin/routes/api.php` — grupos `auth:sanctum` + middleware license.
- `apps/api-admin/tests/Unit/Actions/Licensing/IssueTrialLicenseActionTest.php` — happy path + caso "usuario ya tiene licencia activa" + caso "license revocada no se reactiva".

### Reglas de negocio (cubrir en tests)
- Si el usuario ya tiene licencia activa, no se emite otra (devuelve `DomainException`).
- El `trial_key` es un UUID firmado HS256 con `config('reina.license_secret')`.
- `expires_at = now()->addDays(30)`.
- Al emitir, se loguea en `audit_logs`.

### Criterio de done
- `php artisan test --filter=IssueTrialLicense` pasa.
- Email llega a Gmail real con la key visible.
- `apps/app` puede registrar → ver licencia → copiarla.

---

## **FASE 3 — Catálogo & Modal de Pago**

**Objetivo**: el usuario autenticado ve los planes y dispara un pago (auto o manual).

### Entregables verificables
- Endpoint `GET /api/plans` → lista planes activos.
- Endpoint `POST /api/orders` → crea `Order` en `pending` con `Idempotency-Key` requerida.
- Endpoint `POST /api/payments/stripe/intent` → crea PaymentIntent, devuelve `client_secret`.
- Endpoint `POST /api/payments/binance` → crea orden Binance Pay, devuelve `checkout_url`.
- Endpoint `POST /api/payments/manual` → crea `Payment` en `pending_review`, `expires_at = now + 48h`, con campos de texto (`reference`, `sender_email`?, `sender_phone`?, `amount_cents`, `currency`). Sin upload de archivos.
- Modal en `apps/app` con tabs: *Stripe*, *Binance*, *Pago Móvil*, *Zelle*. Copy-to-clipboard de instrucciones para manuales.
- Middleware `IdempotencyKey` que cachea respuesta por `(user_id, key)` 24h.

### Archivos clave
- `apps/api-admin/app/Http/Controllers/Api/PlanController.php`.
- `apps/api-admin/app/Http/Controllers/Api/OrderController.php`.
- `apps/api-admin/app/Http/Controllers/Api/PaymentController.php`.
- `apps/api-admin/app/Actions/Payments/CreateOrderAction.php`.
- `apps/api-admin/app/Actions/Payments/CreateStripeIntentAction.php`.
- `apps/api-admin/app/Actions/Payments/CreateBinanceOrderAction.php`.
- `apps/api-admin/app/Actions/Payments/SubmitManualPaymentAction.php` — recibe DTO con campos de texto.
- `apps/api-admin/app/Http/Middleware/IdempotencyKey.php`.
- `apps/api-admin/tests/Unit/Actions/Payments/CreateOrderActionTest.php`.
- `apps/api-admin/tests/Unit/Actions/Payments/SubmitManualPaymentActionTest.php`.
- `apps/app/pages/billing/upgrade.vue` — modal con tabs.

### Reglas de negocio (cubrir en tests)
- Una `Order` sólo puede tener `plan_id` válido.
- Reintento con misma `Idempotency-Key` devuelve la misma `Order` sin duplicar.
- Pago manual con `expires_at` ya vencido al submit → rechaza con `DomainException`.
- Stripe requiere `amount_cents` > 0 y `currency = 'usd'`.

### Criterio de done
- Tests pasan.
- En Stripe test mode, un PaymentIntent se crea correctamente.
- En Binance test mode, la URL de checkout se genera.
- Pago manual crea `Payment` con expiración a 48h.

---

## **FASE 4 — Webhooks Automatizados (Stripe + Binance)**

**Objetivo**: cuando el gateway confirma el cobro, la licencia lifetime se emite sin intervención humana.

### Entregables verificables
- Endpoint `POST /api/webhooks/stripe` validando firma `Stripe-Signature` + idempotencia por `event.id`.
- Endpoint `POST /api/webhooks/binance` validando HMAC SHA256 + idempotencia por `notification_id`.
- `ApprovePaymentAction` marca `Payment` como `paid`, marca `Order` como `paid`, dispara `IssueLifetimeLicenseAction`.
- Email transaccional "Pago aprobado + tu lifetime_key + descarga" enviado por Gmail.
- Tabla `webhook_events` registra cada evento recibido con su resultado.

### Archivos clave
- `apps/api-admin/app/Http/Controllers/Api/WebhookController.php`.
- `apps/api-admin/app/Actions/Payments/ApprovePaymentAction.php`.
- `apps/api-admin/app/Actions/Licensing/IssueLifetimeLicenseAction.php` — revoca licencia trial previa, emite nueva `lifetime`.
- `apps/api-admin/app/Notifications/PaymentApprovedNotification.php` (Mailable).
- `apps/api-admin/app/Notifications/LicenseIssuedNotification.php` (Mailable con magic link).
- `apps/api-admin/routes/webhooks.php` — fuera del grupo `auth:sanctum`, con throttle.
- `apps/api-admin/tests/Unit/Actions/Payments/ApprovePaymentActionTest.php`.
- `apps/api-admin/tests/Unit/Actions/Licensing/IssueLifetimeLicenseActionTest.php`.

### Reglas de negocio (cubrir en tests)
- Webhook duplicado (mismo `event.id`) → se ignora silenciosamente.
- Webhook con firma inválida → 401 + log.
- Si la `Order` ya está `paid` → no se duplica licencia.
- Trial previo del mismo usuario → revocado con motivo `upgraded_to_lifetime`.

### Criterio de done
- En Stripe CLI: `stripe trigger payment_intent.succeeded` → licencia lifetime emitida + email enviado.
- Tests con `Http::fake()` validan flujo completo.
- Webhook de Binance con firma válida dispara el mismo flujo.

---

## **FASE 5 — Verificación Manual (Pago Móvil + Zelle)**

**Objetivo**: un admin aprueba o rechaza pagos manuales desde `/admin/payments`.

### Entregables verificables
- Vista Livewire `/admin/payments` con cola de pagos `pending_review` ordenados por antigüedad.
- Acciones: *Aprobar*, *Rechazar* (con nota obligatoria).
- Aprobar → dispara `ApprovePaymentAction` (igual que webhooks).
- Rechazar → email al usuario con motivo + link a reintentar.
- Cron (`schedule:run`) marca como `expired` los `pending_review` con `expires_at < now`.
- Notificación interna por email al equipo `finance@reina-pos.com` cuando entra un pago manual nuevo.

### Archivos clave
- `apps/api-admin/app/Livewire/Admin/Payments/Index.php`.
- `apps/api-admin/app/Livewire/Admin/Payments/Review.php` (modal aprobar/rechazar).
- `apps/api-admin/app/Actions/Payments/RejectPaymentAction.php`.
- `apps/api-admin/app/Console/Commands/ExpirePendingPayments.php`.
- `apps/api-admin/app/Notifications/PaymentRejectedNotification.php`.
- `apps/api-admin/app/Notifications/NewManualPaymentAdminNotification.php`.
- `apps/api-admin/tests/Unit/Actions/Payments/RejectPaymentActionTest.php`.

### Reglas de negocio (cubrir en tests)
- Rechazar sin nota → `DomainException`.
- Aprobar un pago `expired` → `DomainException`.
- El admin que aprueba queda registrado como `reviewed_by` y en `audit_logs`.

### Criterio de done
- Flujo manual completo probado: usuario crea `payment manual` → admin recibe email → aprueba → usuario recibe licencia lifetime.
- Cron corre en producción (`schedule:work` o Railway Cron).

---

## **FASE 6 — Panel Admin**

**Objetivo**: backoffice completo con visibilidad total, control granular y auditoría.

### Entregables verificables
- Roles Spatie: `super_admin`, `finance`, `support`, `viewer`.
- 2FA obligatorio para `super_admin` y `finance`.
- Dashboard `/admin` con widgets:
  - Usuarios totales y nuevos (7d / 30d).
  - Trials activos y días promedio restantes.
  - Conversión trial → paid (%).
  - Pagos por gateway (7d / 30d).
  - Total facturado (One-Time + MRR si hubiera recurrentes).
  - Embudo de conversión del funnel (visit → register → buy).
- Vistas Livewire:
  - `/admin/users` — listado, filtros, ver detalle, suspender.
  - `/admin/licenses` — listado por status, extender trial, revocar.
  - `/admin/orders` — listado con filtros.
  - `/admin/payments` — (Fase 5).
  - `/admin/transactions` — listado con exportación CSV.
  - `/admin/audit` — log de auditoría con filtros.
- Acciones: revocar licencia, extender trial, refund manual.
- Permisos granulares: cada rol sólo ve lo que su policy permite.

### Archivos clave
- `apps/api-admin/app/Livewire/Admin/Dashboard.php`.
- `apps/api-admin/app/Livewire/Admin/Users/Index.php`, `Show.php`.
- `apps/api-admin/app/Livewire/Admin/Licenses/Index.php`, `Show.php`.
- `apps/api-admin/app/Livewire/Admin/Orders/Index.php`.
- `apps/api-admin/app/Livewire/Admin/Transactions/Index.php` (con export CSV).
- `apps/api-admin/app/Livewire/Admin/Audit/Index.php`.
- `apps/api-admin/app/Actions/Licensing/RevokeLicenseAction.php`.
- `apps/api-admin/app/Actions/Licensing/ExtendTrialAction.php`.
- `apps/api-admin/app/Observers/LicenseObserver.php` (escribe en `audit_logs`).
- `apps/api-admin/app/Observers/PaymentObserver.php`.
- `apps/api-admin/app/Policies/` — uno por modelo admin.
- `apps/api-admin/tests/Unit/Actions/Licensing/RevokeLicenseActionTest.php`.
- `apps/api-admin/tests/Unit/Actions/Licensing/ExtendTrialActionTest.php`.

### Reglas de negocio (cubrir en tests)
- Revocar una licencia `lifetime` requiere nota de motivo (en `revoked_reason`).
- Extender trial más allá de 30 días requiere rol `super_admin`.
- Toda acción sensible escribe en `audit_logs`.

### Criterio de done
- Login admin → 2FA → dashboard con datos reales.
- 4 roles creados con policies verificadas (intentar acción no permitida → 403).
- Exportar CSV de transactions funciona.

---

## **FASE 7 — Onboarding Post-Compra**

**Objetivo**: el usuario que ya pagó sabe exactamente qué hacer y descarga el `.exe` sin fricción.

### Entregables verificables
- Email D+0: *"Primeros pasos con Reina POS"* — link al video tutorial + magic link de descarga.
- Email D+3: *"3 tips para configurar tu inventario en menos de 10 minutos"*.
- Email D+7: invitación al grupo de soporte (WhatsApp Business link).
- Página `/onboarding` en `apps/app` con checklist:
  - 1. Descargá Reina POS (botón → magic link).
  - 2. Activá tu licencia (mostrar `*_key` + instrucciones de activación en el desktop).
  - 3. Configurá tu primera caja.
- Magic link firmado HS256 con expiración 24h → redirige a la URL externa donde está el `.exe`.
- Soporte vía WhatsApp Business + email de soporte.

### Archivos clave
- `apps/api-admin/app/Actions/Licensing/GenerateDownloadLinkAction.php` — emite magic link firmado.
- `apps/api-admin/app/Http/Controllers/Api/DownloadController.php` — valida firma → 302 a URL externa (`config('reina.desktop_download_url')`).
- `apps/api-admin/app/Notifications/OnboardingD0Notification.php`, `D3Notification.php`, `D7Notification.php`.
- `apps/api-admin/app/Console/Commands/SendOnboardingEmails.php` (corre diariamente).
- `apps/app/pages/onboarding.vue`.

### Reglas de negocio (cubrir en tests)
- Magic link expirado (>24h) → `DomainException`.
- Magic link con firma inválida → `DomainException`.
- Sólo se emite un magic link activo a la vez por usuario (revoca el anterior).

### Criterio de done
- Tras pagar, el usuario recibe email con magic link → click → llega a la URL de descarga.
- Cron envía D+0/D+3/D+7.

---

## **FASE 8 — Analytics, Tracking del Funnel & SEO Continuo**

**Objetivo**: medir todo el journey sin herramientas externas.

### Entregables verificables
- Tracking interno completo (Fase 1 + eventos restantes):
  - `register_started`, `register_completed`
  - `trial_issued`
  - `pricing_viewed`, `plan_selected`, `payment_initiated`, `payment_succeeded`, `payment_failed`
  - `license_activated` (cuando el desktop reporte vía API, opcional)
- Dashboard en `/admin/funnel` con:
  - Tabla embudo por paso (visitantes únicos, conversion %).
  - Gráfico de pagos por gateway/día.
  - Cohortes trial → paid por semana de registro.
- SEO técnico continuo:
  - `sitemap.xml` dinámico (rutas marketing + blog).
  - `robots.txt`.
  - Schema.org en landing y blog.
- Blog inicial: 3 artículos pilares (*Cómo elegir un POS*, *Gestión de inventario en bodegas*, *Reina POS vs. suscripciones mensuales*).

### Archivos clave
- `apps/api-admin/app/Actions/Tracking/RecordFunnelEventAction.php` (idempotente por `event_id` si viene del cliente).
- `apps/api-admin/app/Http/Controllers/Api/TrackingController.php`.
- `apps/api-admin/app/Http/Middleware/TrackFunnelEvent.php` (en `apps/marketing` y `apps/app`).
- `apps/api-admin/app/Livewire/Admin/Funnel/Index.php`.
- `apps/api-admin/app/Livewire/Admin/Funnel/Cohorts.php`.
- `apps/marketing/server/routes/sitemap.xml.ts`.
- `apps/marketing/pages/blog/[slug].vue` y `apps/marketing/content/blog/*.md`.

### Criterio de done
- Dashboard muestra datos reales del funnel.
- Sitemap.xml accesible en `/sitemap.xml`.
- 3 artículos publicados.

---

## **FASE 9 — QA, Performance & Launch**

**Objetivo**: el sistema sale a producción con confianza.

### Entregables verificables
- **E2E (Playwright)** sobre `apps/marketing` y `apps/app`:
  - Registro completo → ver licencia.
  - Compra con Stripe test → ver licencia lifetime.
  - Compra manual → admin aprueba → ver licencia.
- **Feature tests (PHPUnit)** sobre Laravel:
  - Auth flow.
  - Webhook Stripe con firma válida e inválida.
  - Webhook Binance con HMAC válido e inválido.
  - Cron de expiración.
- **Carga (k6)** sobre endpoints críticos:
  - `POST /api/auth/register` (50 RPS, p95 < 500ms).
  - `POST /api/webhooks/stripe` (100 RPS, p95 < 200ms).
- **Legal**: Términos, Privacidad, Cookies banner (`apps/marketing/components/CookieBanner.vue`), Política de reembolso.
- **Runbook** (`infra/RUNBOOK.md`): variables de entorno, secretos en Railway, rollback en 1 click.
- **Monitoreo**: Sentry (Laravel + Nuxt) + UptimeRobot sobre `/up`.
- **Launch checklist**:
  - DNS configurado.
  - Certificados SSL (Railway los provee automático).
  - MAIL_MAILER apunta a Gmail productivo con App Password rotada.
  - STRIPE_SECRET_KEY y BINANCE_PAY_KEY productivos.
  - Backup automático de Postgres (Railway Pro).

### Archivos clave
- `tests/e2e/` (Playwright).
- `tests/load/` (k6 scripts).
- `infra/RUNBOOK.md`.
- `infra/LAUNCH_CHECKLIST.md`.

### Criterio de done
- 100 % de los E2E pasan.
- k6 no rompe los SLOs definidos.
- Runbook revisado por 2 personas.
- Deploy productivo con Sentry capturando errores reales.

---

# 🎬 Hand-off entre fases

Cada fase cierra con:

1. **Code review** del agente `laravel-architect` contra la skill `laravel-architecture`.
2. **`php artisan test`** verde.
3. **Deploy a staging en Railway** + smoke test manual.
4. **Commit con convención**: `feat(fase-N): <descripción>` o `chore(fase-N): <descripción>`.
5. **Actualización de este archivo** si algo cambió respecto al plan original.

Una fase **no se considera terminada** hasta que esos 5 puntos están cumplidos.
