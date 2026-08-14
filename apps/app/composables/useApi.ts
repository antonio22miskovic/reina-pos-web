/**
 * Cliente HTTP centralizado.
 *
 * Añade automáticamente el token Sanctum desde el store de auth
 * y deserializa el sobre `{ success, message, data, errors }` del backend.
 */

export interface ApiEnvelope<T = unknown> {
  success: boolean
  message?: string
  data: T
  errors?: Record<string, string[]> | null
}

export const useApi = () => {
  const config = useRuntimeConfig()
  const apiBase = config.public.apiBase
  const auth = useAuthStore()

  /**
   * Wrapper sobre $fetch que:
   *  - Añade Authorization: Bearer <token>
   *  - Lanza ApiError si success === false
   *  - Devuelve solo `data` del envelope
   */
  const request = async <T = unknown>(
    path: string,
    options: Record<string, unknown> = {}
  ): Promise<T> => {
    const url = `${apiBase}/api${path}`

    try {
      const envelope = await $fetch<ApiEnvelope<T>>(url, {
        ...options,
        headers: {
          Accept: 'application/json',
          ...(auth.token ? { Authorization: `Bearer ${auth.token}` } : {}),
          ...((options.headers as Record<string, string>) || {}),
        },
      })

      if (!envelope.success) {
        throw new ApiError(envelope.message || 'Error del servidor.', envelope.errors)
      }

      return envelope.data
    } catch (err: unknown) {
      // Si $fetch ya parseó el envelope y success era false, lo re-emitimos.
      throw err
    }
  }

  return { request, apiBase }
}

/**
 * Error tipado para respuestas del backend Laravel.
 */
export class ApiError extends Error {
  errors?: Record<string, string[]> | null
  constructor(message: string, errors?: Record<string, string[]> | null) {
    super(message)
    this.name = 'ApiError'
    this.errors = errors
  }
}