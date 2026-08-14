import { useAuthStore } from '~/stores/auth'

/**
 * Middleware global de autenticación.
 * Protege todas las rutas excepto /login y /register.
 */
export default defineNuxtRouteMiddleware((to) => {
  const auth = useAuthStore()

  // Hidrata desde localStorage en la primera navegación del cliente.
  if (!auth.ready) {
    auth.hydrate()
  }

  const publicRoutes = ['/login', '/register']
  const isPublic = publicRoutes.includes(to.path)

  if (!auth.isAuthenticated && !isPublic) {
    return navigateTo('/login')
  }

  // Si está logueado y va a login/register, lo mandamos a su panel.
  if (auth.isAuthenticated && isPublic) {
    return navigateTo('/mi-licencia')
  }
})