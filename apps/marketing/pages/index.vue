<template>
  <div>
    <HeroSection />
    <SocialProofBar />
    <PainSolution />
    <FeaturesGrid />
    <DemoInteractive v-if="false" />
    <PricingTable />
    <TestimonialsCarousel />
    <FaqAccordion />
    <CtaFinal />
  </div>
</template>

<script setup lang="ts">
useHead({
  title: 'Reina POS — El POS que tu negocio necesita para escalar',
  meta: [
    {
      name: 'description',
      content: 'Software de punto de venta con licencia de por vida. Cobra en 3 segundos, controla tu inventario y obtén reportes en tiempo real. Sin suscripciones.',
    },
  ],
})

// Schema.org: Organization + WebSite + SoftwareApplication + Product.
useHead({
  script: [
    {
      type: 'application/ld+json',
      innerHTML: JSON.stringify({
        '@context': 'https://schema.org',
        '@graph': [
          {
            '@type': 'Organization',
            '@id': 'https://reina-pos.com/#organization',
            name: 'Reina POS',
            url: 'https://reina-pos.com',
            logo: 'https://reina-pos.com/icon-r-corona.svg',
            contactPoint: {
              '@type': 'ContactPoint',
              email: 'soporte@reina-pos.com',
              contactType: 'customer support',
              availableLanguage: 'Spanish',
            },
          },
          {
            '@type': 'WebSite',
            '@id': 'https://reina-pos.com/#website',
            url: 'https://reina-pos.com',
            name: 'Reina POS',
            inLanguage: 'es-ES',
            publisher: { '@id': 'https://reina-pos.com/#organization' },
            potentialAction: {
              '@type': 'SearchAction',
              target: 'https://reina-pos.com/blog?q={search_term_string}',
              'query-input': 'required name=search_term_string',
            },
          },
          {
            '@type': 'SoftwareApplication',
            name: 'Reina POS',
            applicationCategory: 'BusinessApplication',
            operatingSystem: 'Windows 10, Windows 11, macOS 11+',
            description: 'Software de punto de venta con licencia de por vida. Cobra rápido, controla inventario y obtén reportes en tiempo real.',
            offers: {
              '@type': 'Offer',
              price: '149',
              priceCurrency: 'USD',
              availability: 'https://schema.org/InStock',
              url: 'https://reina-pos.com/precios',
            },
            publisher: { '@id': 'https://reina-pos.com/#organization' },
          },
        ],
      }),
    },
  ],
})
</script>