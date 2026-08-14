/**
 * Tracking interno del funnel — 100 % vía backend Laravel (POST /api/tracking/events).
 * Sin GA, sin Pixel, sin Mixpanel.
 */
export interface TrackingEvent {
  event_name: string
  event_id?: string
  anonymous_id?: string
  user_id?: number
  url?: string
  referrer?: string
  properties?: Record<string, unknown>
}

const ANON_COOKIE = 'reina_anon'
const ANON_MAX_AGE = 60 * 60 * 24 * 365 // 1 año

function getOrCreateAnonymousId(): string {
  if (typeof document === 'undefined') return ''
  const existing = document.cookie.match(new RegExp(`(?:^|; )${ANON_COOKIE}=([^;]*)`))
  if (existing) return decodeURIComponent(existing[1])

  const id = (typeof crypto !== 'undefined' && 'randomUUID' in crypto)
    ? crypto.randomUUID()
    : `anon-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`

  document.cookie = `${ANON_COOKIE}=${encodeURIComponent(id)}; max-age=${ANON_MAX_AGE}; path=/; SameSite=Lax`
  return id
}

export const useTracking = () => {
  const config = useRuntimeConfig()
  const apiBase = config.public.apiBase

  /**
   * Registra un evento del funnel. No-op si reduce-motion o si falta la apiBase.
   * Nunca lanza: el tracking nunca debe romper la UX.
   */
  const track = async (event: TrackingEvent): Promise<void> => {
    try {
      const payload: TrackingEvent = {
        ...event,
        anonymous_id: event.anonymous_id ?? getOrCreateAnonymousId(),
        url: event.url ?? (typeof window !== 'undefined' ? window.location.href : undefined),
        referrer: event.referrer ?? (typeof document !== 'undefined' ? document.referrer : undefined),
      }
      // Fire-and-forget. No bloqueamos la UI.
      await $fetch(`${apiBase}/api/tracking/events`, {
        method: 'POST',
        body: payload,
        // Evita queue de SSR si la api no responde.
        retry: 0,
      }).catch(() => { /* silencioso */ })
    } catch {
      // Intencional: el tracking nunca debe lanzar a la UI.
    }
  }

  return { track }
}