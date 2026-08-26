import { test, expect } from '@playwright/test'

/**
 * Smoke E2E del dashboard del usuario (apps/app).
 *
 * Requisito: el backend Laravel (puerto 8002) y el front (3002) deben estar corriendo.
 * Configurar `.env.testing` con REINA_LICENSE_SECRET y DB postgres activa.
 */

test.describe('Auth flow', () => {
    test('register → login → ver licencia', async ({ page, request }) => {
        const email = `e2e-${Date.now()}@example.com`

        // 1) Register via API (más rápido y determinista).
        const reg = await request.post('/api/auth/register', {
            data: { name: 'E2E User', email, password: 'secret123' },
            headers: { Accept: 'application/json' },
        })
        expect(reg.status()).toBe(201)
        const token = (await reg.json()).data.token

        // 2) Visita /mi-licencia sin auth → redirige a /login.
        await page.goto('/mi-licencia')
        await expect(page).toHaveURL(/\/login$/)

        // 3) Inyecta el token Sanctum en localStorage y recarga.
        await page.evaluate((tok) => {
            localStorage.setItem('reina_auth', JSON.stringify({ token: tok, user: {}, license: null }))
        }, token)

        // 4) /mi-licencia debe mostrar la licencia trial.
        await page.goto('/mi-licencia')
        await expect(page.getByText('Reina POS')).toBeVisible()
        await expect(page.getByText('Prueba 30 días')).toBeVisible()
    })
})

test.describe('SPA privacy', () => {
    test('página privada tiene meta robots noindex', async ({ page }) => {
        await page.goto('/login')
        const robots = await page.locator('meta[name="robots"]').getAttribute('content')
        expect(robots).toBe('noindex, nofollow')
    })

    test('billing/upgrade SÍ es indexable', async ({ page }) => {
        await page.goto('/billing/upgrade')
        const robots = await page.locator('meta[name="robots"]').getAttribute('content')
        // null = no tiene meta robots (por defecto el middleware no lo aplica)
        expect(robots).not.toBe('noindex, nofollow')
    })
})