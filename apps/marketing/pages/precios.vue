<template>
  <section class="section bg-reina-gradient-soft">
    <div class="container-page max-w-4xl">
      <div class="text-center mb-12">
        <span class="eyebrow reveal">Comparativa</span>
        <h1 class="h1 reveal reveal-delay-1">
          Elegí cómo <span class="gradient-text">empezar</span>
        </h1>
        <p class="lead reveal reveal-delay-2 mt-4 max-w-2xl mx-auto">
          Probá gratis 30 días o comprá directo tu licencia de por vida. Vos decidís.
        </p>
      </div>

      <PricingTable />

      <div class="reveal mt-12 sm:mt-16 max-w-2xl mx-auto card p-6 sm:p-8 text-center">
        <h3 class="font-display text-xl font-bold text-reina-dark-900 mb-2">¿Tenés dudas?</h3>
        <p class="text-reina-dark-600 mb-5">
          Escribinos por WhatsApp y te ayudamos a elegir el plan que mejor te queda.
        </p>
        <a
          href="https://wa.me/584140000000"
          target="_blank"
          rel="noopener"
          class="btn-primary"
        >
          Hablar por WhatsApp
        </a>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
useHead({ title: 'Precios — Reina POS' })
</script>