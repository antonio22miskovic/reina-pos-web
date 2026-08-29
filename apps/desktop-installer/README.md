# Reina POS · Desktop installer

Este directorio contiene el instalador `.exe` de Reina POS (binario para Windows).

## Archivo actual

- `reina-pos-setup.exe` — instalador firmado. **No editar manualmente.**

## Cómo se distribuye

- El backend Laravel emite un magic link de descarga (`/api/download/{token}`) que redirige al asset versionado.
- La URL final se configura vía `REINA_DESKTOP_DOWNLOAD_URL` en `.env` / Railway.
- Cada release del instalador debe acompañarse de un commit que actualice este archivo + tag Git.

## Versionado

| Versión | Fecha       | Notas |
|---------|-------------|-------|
| v0.1.0  | 2026-Q3     | Build inicial, validación 2FA + license JWT RS256, 30 días trial |

## Regeneración

Para regenerar el binario:
1. Compilar el código fuente del POS desktop (repositorio aparte).
2. Firmar el ejecutable con el certificado de Reina POS.
3. Reemplazar el archivo en este directorio.
4. Commit + tag (ej. `v0.2.0`) + actualizar `REINA_DESKTOP_DOWNLOAD_URL` en producción.
