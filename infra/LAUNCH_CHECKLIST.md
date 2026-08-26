# Launch Checklist — Reina POS

## Pre-launch (1 semana antes)

### Técnico
- [ ] Migraciones aplicadas en producción.
- [ ] Seeds ejecutados (planes + roles).
- [ ] Super admin creado con contraseña segura + 2FA activado.
- [ ] Variables de entorno completas en Railway (sin placeholders).
- [ ] DNS configurado (reina-pos.com, app.reina-pos.com, api.reina-pos.com).
- [ ] SSL activo en los 3 subdominios.
- [ ] Sentry integrado (Laravel + Nuxt).
- [ ] UptimeRobot activo en los 3 endpoints públicos.
- [ ] Backups automatizados de Postgres configurados.
- [ ] Stripe en **LIVE** mode + webhook firmado apuntando a producción.
- [ ] Binance Pay en producción + webhook firmado.
- [ ] Gmail SMTP con App Password actualizado.
- [ ] `REINA_PAYMENTS_LIVE=true` en el backend de producción.

### Legal
- [ ] `/legal/terminos` revisado por abogado (opcional pero recomendado).
- [ ] `/legal/privacidad` cumple con RGPD / equivalente local.
- [ ] `/legal/cookies` lista todas las cookies usadas.
- [ ] `/legal/reembolso` clara sobre la ventana de 30 días.

### Marketing
- [ ] Landing probada en Chrome / Firefox / Safari / Edge.
- [ ] Lighthouse ≥ 90 en mobile y desktop.
- [ ] Sitemap.xml + robots.txt en producción.
- [ ] Schema.org (Organization + WebSite + SoftwareApplication) validado en Google Rich Results Test.
- [ ] 3 artículos del blog publicados.
- [ ] OG image probada (en WhatsApp, Facebook, Twitter).
- [ ] Links de pago probados con tarjeta real + crypto real.
- [ ] Magic link de descarga probado → llega al .exe.

### Equipo
- [ ] 1 super_admin con 2FA + recovery codes guardados en lugar seguro.
- [ ] Al menos 1 usuario con rol `finance` para revisar pagos manuales.
- [ ] Email `finance@reina-pos.com` operativo + notifica al equipo.
- [ ] Runbook (`infra/RUNBOOK.md`) revisado por 2 personas.
- [ ] Grupo de WhatsApp / Slack para alertas operativas.

## Día del launch

### Mañana (8:00 AM)
- [ ] Deploy 3 servicios a Railway.
- [ ] Verificar `/up` del backend + landing `https://reina-pos.com`.
- [ ] Probar registro end-to-end con email real.
- [ ] Probar compra con tarjeta de prueba (Stripe test mode primero, después live).

### Tarde
- [ ] Activar cron `reina:expire-pending-payments` (ya en Kernel; verificar que corra).
- [ ] Verificar que UptimeRobot ya está escaneando.
- [ ] Revisar Sentry — no debe haber errores.
- [ ] Posts en redes: anuncio oficial con copy en español.

### Noche
- [ ] Monitoreo pasivo: dejar Railway dashboard + Sentry abiertos en una pestaña.
- [ ] Responder a cualquier issue de onboarding dentro de 24h.

## Post-launch (1 semana después)

- [ ] Revisar métricas:
  - Conversión visitor → register (debería ser 2-5 %)
  - Conversión register → paid (trial → paid + lifetime → paid)
- [ ] Primer cobro real: verificar que el flujo completo termina con licencia emitida.
- [ ] Emails transaccionales verificados (trial, D+0, D+3, D+7).
- [ ] Ajustar copy si hay feedback negativo en los primeros 5 usuarios.
- [ ] Backup verificado: hacer un dump y restaurar en staging.

## Métricas a monitorear (primer mes)

| KPI | Target | Cómo se mide |
|---|---|---|
| Visitas únicas / día | — | `tracking_events.page_view` |
| Conversión visitor → register | 2-5 % | `/admin/funnel` |
| Conversión trial → paid | 5-15 % | `MaterializeFunnelCohorts` |
| Tiempo medio onboarding | < 24h | D+0 sent vs license issued |
| Errores 5xx | < 1 % | Sentry + Railway logs |
| Uptime | > 99.9 % | UptimeRobot |
| Latencia p95 register | < 800ms | k6 + Sentry performance |