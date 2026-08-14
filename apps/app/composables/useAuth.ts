import { useAuthStore, type AuthLicense } from '~/stores/auth'

interface RegisterPayload { name: string; email: string; password: string }
interface LoginPayload    { email: string; password: string }

/**
 * Composable de autenticación. Encapsula las llamadas a /api/auth/* y la
 * actualización del store.
 */
export const useAuth = () => {
  const { request } = useApi()
  const store = useAuthStore()

  const register = async (payload: RegisterPayload) => {
    const data = await request<{ token: string; user: any; license: AuthLicense | null }>(
      '/auth/register',
      { method: 'POST', body: payload }
    )
    store.setSession({ token: data.token, user: data.user, license: data.license })
    return data
  }

  const login = async (payload: LoginPayload) => {
    const data = await request<{ token: string; user: any; license: AuthLicense | null }>(
      '/auth/login',
      { method: 'POST', body: payload }
    )
    store.setSession({ token: data.token, user: data.user, license: data.license })
    return data
  }

  const logout = async () => {
    try {
      await request('/auth/logout', { method: 'POST' })
    } catch {
      // igual limpiamos el store
    } finally {
      store.clear()
    }
  }

  return { register, login, logout }
}