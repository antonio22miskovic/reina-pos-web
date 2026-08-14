import { defineStore } from 'pinia'

export interface AuthUser {
  id: number
  name: string
  email: string
}

export interface AuthLicense {
  key: string
  status: string
  plan_code: string
  plan_name: string
  issued_at: string | null
  expires_at: string | null
  is_lifetime: boolean
}

interface AuthState {
  token: string | null
  user: AuthUser | null
  license: AuthLicense | null
  ready: boolean
}

const STORAGE_KEY = 'reina_auth'

/**
 * Store de autenticación del usuario (Pinia).
 * Persiste token, user y license en localStorage para sobrevivir refreshes.
 */
export const useAuthStore = defineStore('auth', {
  state: (): AuthState => ({
    token: null,
    user: null,
    license: null,
    ready: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.token && !!state.user,
    licenseDaysRemaining: (state) => {
      if (!state.license?.expires_at) return null
      const ms = new Date(state.license.expires_at).getTime() - Date.now()
      return Math.max(0, Math.ceil(ms / (1000 * 60 * 60 * 24)))
    },
  },

  actions: {
    /**
     * Hidrata el store desde localStorage en el cliente.
     */
    hydrate() {
      if (import.meta.server) return
      try {
        const raw = localStorage.getItem(STORAGE_KEY)
        if (raw) {
          const parsed = JSON.parse(raw)
          this.token = parsed.token ?? null
          this.user = parsed.user ?? null
          this.license = parsed.license ?? null
        }
      } catch {
        // localStorage corrupto — limpiamos.
        localStorage.removeItem(STORAGE_KEY)
      }
      this.ready = true
    },

    /**
     * Persiste el estado actual en localStorage.
     */
    persist() {
      if (import.meta.server) return
      localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify({ token: this.token, user: this.user, license: this.license })
      )
    },

    /**
     * Limpia todo el estado.
     */
    clear() {
      this.token = null
      this.user = null
      this.license = null
      if (import.meta.client) localStorage.removeItem(STORAGE_KEY)
    },

    /**
     * Llamado tras register o login.
     */
    setSession(payload: { token: string; user: AuthUser; license: AuthLicense | null }) {
      this.token = payload.token
      this.user = payload.user
      this.license = payload.license
      this.persist()
    },
  },
})