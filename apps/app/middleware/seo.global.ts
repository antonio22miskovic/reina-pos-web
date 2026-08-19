/**
 * Middleware global de apps/app: añade `noindex, nofollow` a TODAS las páginas
 * por defecto. Las páginas públicas (/billing/upgrade) lo desactivan
 * explícitamente para que Google las indexe si se comparten.
 */
export default defineNuxtRouteMiddleware((to) => {
  // Páginas que sí queremos indexables.
  const publicIndexable = ['/billing/upgrade', '/gracias']

  if (publicIndexable.includes(to.path)) {
    return
  }

  useHead({
    meta: [
      { name: 'robots', content: 'noindex, nofollow' },
    ],
  })
})