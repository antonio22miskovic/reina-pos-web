# apps/app

Dashboard autenticado del usuario (post-login). **Nuxt 3 SPA** que consume la API Laravel con Sanctum tokens.

## Estado
**Placeholder.** Se inicializa con `npx nuxi@latest init .` al cerrar la Fase 0 / abrir la Fase 2.

## Responsabilidades
- `/login`, `/register` — auth con la API.
- `/mi-licencia` — ver `*_key`, copiar, descargar magic link.
- `/billing/upgrade` — modal de pago con tabs (Stripe, Binance, Pago Móvil, Zelle).
- `/onboarding` — checklist post-compra (D+0).
- `/descargas` — magic link firmado al `.exe` externo.

## Convenciones
- SPA mode (`ssr: false`) porque las páginas requieren token Sanctum.
- Pinia para estado de sesión y licencia activa.
- Cliente HTTP compartido con `apps/marketing` (paquete `packages/shared-types`).
- Idéntica paleta/tipografía que el resto.

## Variables de entorno esperadas
```
NUXT_PUBLIC_API_BASE=http://localhost:8000
```