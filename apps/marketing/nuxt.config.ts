// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2024-11-01',
  devtools: { enabled: true },

  ssr: true,

  modules: [
    '@nuxt/image',
    '@vueuse/nuxt',
    '@nuxt/content',
  ],

  css: ['~/assets/css/main.css'],

  content: {
    documentDriven: false,
    highlight: {
      theme: 'github-dark',
      preload: ['php', 'bash', 'json', 'yaml', 'vue', 'ts', 'js'],
    },
    markdown: {
      anchorLinks: { depth: 4 },
    },
  },

  app: {
    head: {
      htmlAttrs: { lang: 'es' },
      title: 'Reina POS — El POS que tu negocio necesita para escalar',
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1, viewport-fit=cover' },
        { name: 'description', content: 'Software de punto de venta con licencia de por vida. Cobra en 3 segundos, controla tu inventario y obtén reportes en tiempo real. Sin suscripciones.' },
        { name: 'theme-color', content: '#0E1B3A' },
        { name: 'msapplication-TileColor', content: '#0E1B3A' },
        { name: 'format-detection', content: 'telephone=no' },

        // Open Graph
        { property: 'og:type', content: 'website' },
        { property: 'og:site_name', content: 'Reina POS' },
        { property: 'og:locale', content: 'es_ES' },
        { property: 'og:title', content: 'Reina POS — El POS que tu negocio necesita' },
        { property: 'og:description', content: 'Cobra en 3 segundos. Inventario exacto al instante. Reportes en tiempo real. Licencia de por vida, sin suscripciones.' },
        { property: 'og:image', content: '/og.png' },

        // Twitter
        { name: 'twitter:card', content: 'summary_large_image' },
        { name: 'twitter:title', content: 'Reina POS' },
        { name: 'twitter:description', content: 'Cobra en 3 segundos. Inventario exacto al instante.' },
      ],
      link: [
        { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' },
        { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
        { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&display=swap',
        },
      ],
    },
  },

  runtimeConfig: {
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://localhost:8000',
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'http://localhost:3000',
    },
  },

  nitro: {
    compressPublicAssets: true,
  },

  experimental: {
    payloadExtraction: false,
  },

  postcss: {
    plugins: {
      tailwindcss: {},
      autoprefixer: {},
    },
  },
})