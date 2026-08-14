# apps/marketing

Landing pública de Reina POS. **Nuxt 3 SSR** con `@nuxt/image`, `@vueuse/motion` y `GSAP` para animaciones de scroll-driven y CTAs de alta conversión.

## Estado
**Placeholder.** Se inicializa con `npx nuxi@latest init .` al cerrar la Fase 0 / abrir la Fase 1.

## Responsabilidades
- `/` — hero animado + secciones de dolor/solución/demo/features/pricing/testimonios/FAQ/CTA final.
- `/precios` — tabla Trial vs Lifetime.
- `/gracias` — confirmación post-compra.
- `/blog/[slug]` — 3+ artículos SEO pilares.
- `/legal/*` — términos, privacidad, cookies, reembolso.

## Convenciones
- SSR habilitado para SEO.
- Sin estado de cliente sensible (todo el tracking va vía `useTracking` → `/api/tracking/events` del backend Laravel).
- i18n: español único (sin módulo `@nuxtjs/i18n`).
- Idéntica paleta/tipografía que `apps/api-admin` vía tokens Tailwind compartidos.

## Variables de entorno esperadas
```
NUXT_PUBLIC_API_BASE=http://localhost:8000
```