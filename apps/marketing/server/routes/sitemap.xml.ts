import { serverQueryContent } from '#content/server'

/**
 * Sitemap.xml dinámico para SEO.
 * Cache en memoria por 6h (re-deploy invalida).
 */
export default defineCachedEventHandler(
  async (event) => {
    const siteUrl = 'https://reina-pos.com'

    // Rutas estáticas de marketing.
    const staticRoutes = [
      { loc: '/', changefreq: 'weekly', priority: 1.0 },
      { loc: '/precios', changefreq: 'weekly', priority: 0.9 },
      { loc: '/gracias', changefreq: 'monthly', priority: 0.3 },
      { loc: '/blog', changefreq: 'weekly', priority: 0.7 },
      { loc: '/legal/terminos', changefreq: 'yearly', priority: 0.3 },
      { loc: '/legal/privacidad', changefreq: 'yearly', priority: 0.3 },
      { loc: '/legal/cookies', changefreq: 'yearly', priority: 0.3 },
      { loc: '/legal/reembolso', changefreq: 'yearly', priority: 0.3 },
    ]

    // Rutas del blog (de @nuxt/content).
    let blogRoutes: { loc: string; lastmod?: string }[] = []
    try {
      const posts = await serverQueryContent(event).where({ _path: { $icontains: '/blog/' } }).find()
      blogRoutes = (posts || [])
        .filter((p: any) => p._path && p._path !== '/blog' && !p._draft)
        .map((p: any) => ({
          loc: `${siteUrl}${p._path}`,
          lastmod: p.updatedAt || p.createdAt,
        }))
    } catch {
      // @nuxt/content no instalado todavía (tests) — seguimos con estáticas.
    }

    const allRoutes = [
      ...staticRoutes.map((r) => ({ ...r, loc: `${siteUrl}${r.loc}` })),
      ...blogRoutes,
    ]

    const xml = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${allRoutes
  .map(
    (r) => `  <url>
    <loc>${r.loc}</loc>${r.lastmod ? `\n    <lastmod>${r.lastmod}</lastmod>` : ''}${r.changefreq ? `\n    <changefreq>${r.changefreq}</changefreq>` : ''}${r.priority != null ? `\n    <priority>${r.priority}</priority>` : ''}
  </url>`
  )
  .join('\n')}
</urlset>`

    setResponseHeader(event, 'Content-Type', 'application/xml; charset=UTF-8')
    return xml
  },
  {
    maxAge: 60 * 60 * 6, // 6 horas
    name: 'sitemap',
    getKey: () => 'sitemap.xml',
  }
)