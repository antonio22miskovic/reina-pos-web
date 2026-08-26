import { test, expect } from '@playwright/test'

test.describe('Marketing — landing', () => {
    test('home carga con secciones clave', async ({ page }) => {
        await page.goto('/')

        // Brand.
        await expect(page).toHaveTitle(/Reina POS/)
        // Hero copy.
        await expect(page.getByText('Cobra en', { exact: false })).toBeVisible()
        await expect(page.getByRole('link', { name: /Quiero mis 30 días/i }).first()).toBeVisible()
        // CTAs secundarios.
        await expect(page.getByRole('link', { name: /Comprar licencia/i }).first()).toBeVisible()
        // Secciones.
        await expect(page.locator('#features')).toBeVisible()
        await expect(page.locator('#pricing')).toBeVisible()
        await expect(page.locator('#faq')).toBeVisible()
        await expect(page.locator('#cta-final')).toBeVisible()
    })

    test('precios muestra Trial + Lifetime', async ({ page }) => {
        await page.goto('/precios')
        await expect(page.getByText(/Prueba 30 días/i)).toBeVisible()
        await expect(page.getByText(/Licencia de por vida/i)).toBeVisible()
        await expect(page.getByText(/\$149/)).toBeVisible()
    })

    test('blog lista los 3 artículos', async ({ page }) => {
        await page.goto('/blog')
        await expect(page.getByText(/Cómo elegir/i)).toBeVisible()
        await expect(page.getByText(/Gestión de inventario/i)).toBeVisible()
        await expect(page.getByText(/matemática real/i)).toBeVisible()
    })

    test('sitemap.xml responde 200 con formato válido', async ({ request }) => {
        const res = await request.get('/sitemap.xml')
        expect(res.status()).toBe(200)
        const body = await res.text()
        expect(body).toContain('<urlset')
        expect(body).toContain('<loc>')
    })

    test('robots.txt expone sitemap', async ({ request }) => {
        const res = await request.get('/robots.txt')
        expect(res.status()).toBe(200)
        const body = await res.text()
        expect(body).toContain('Sitemap:')
        expect(body).toContain('Disallow: /admin')
    })
})

test.describe('Marketing — responsive', () => {
    test.use({ viewport: { width: 375, height: 812 } }) // iPhone

    test('home mobile muestra CTAs accesibles sin scroll horizontal', async ({ page }) => {
        await page.goto('/')
        const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth)
        const clientWidth = await page.evaluate(() => document.documentElement.clientWidth)
        expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 1) // 1px de tolerancia
        await expect(page.getByRole('link', { name: /Quiero mis 30 días/i }).first()).toBeVisible()
    })
})