/**
 * Composable para solicitar un token de descarga del instalador y abrirlo.
 *
 * Flujo:
 *  1. Pide al backend un token one-time (POST /api/me/download-token).
 *  2. El backend responde con { token, url, expires_at }.
 *  3. Redirige el browser al `url` (que apunta a /api/download/{token} → 302 al .exe).
 */
export function useDownload() {
  const { request } = useApi()

  /**
   * Solicita un token de descarga y abre la URL (que termina en el .exe externo).
   *
   * @returns el token emitido (opcional, para mostrar en UI antes de redirigir).
   */
  const startDownload = async (): Promise<void> => {
    const data = await request<{ url: string; token: string; expires_at: string }>(
      '/me/download-token'
    )
    if (typeof window !== 'undefined' && data.url) {
      window.location.href = data.url
    }
  }

  return { startDownload }
}