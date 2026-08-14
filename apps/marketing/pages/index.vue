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
  title: 'Reina POS — Cobra rápido, controla tu inventario, sin suscripciones',
  meta: [
    {
      name: 'description',
      content: 'Software de punto de venta con licencia de por vida. Cobra en 3 segundos, inventario exacto al instante, reportes en tiempo real. 30 días gratis.',
    },
  ],
})

// Schema.org Product + FAQPage para SEO rico.
useHead({
  script: [
    {
      type: 'application/ld+json',
      innerHTML: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'Product',
        name: 'Reina POS — Software de punto de venta',
        description: 'Sistema POS con licencia de por vida. Cobra rápido, controla tu inventario y entiende tu negocio en tiempo real.',
        brand: { '@type': 'Brand', name: 'Reina POS' },
        offers: [
          {
            '@type': 'Offer',
            name: 'Prueba 30 días',
            price: '0',
            priceCurrency: 'USD',
            availability: 'https://schema.org/InStock',
          },
          {
            '@type': 'Offer',
            name: 'Licencia de por vida',
            price: '149',
            priceCurrency: 'USD',
            availability: 'https://schema.org/InStock',
          },
        ],
      }),
    },
  ],
})
</script>