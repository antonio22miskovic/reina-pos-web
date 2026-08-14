<template>
  <section class="section bg-white">
    <div class="container-page max-w-2xl text-center">
      <div class="reveal inline-flex h-16 w-16 rounded-2xl bg-reina-gradient items-center justify-center mb-6 shadow-reina-glow">
        <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
      </div>
      <h1 class="h1 reveal reveal-delay-1">
        ¡Listo! <span class="gradient-text">Estás adentro.</span>
      </h1>
      <p class="lead reveal reveal-delay-2 mt-6">
        Te enviamos un email con los próximos pasos. Mientras tanto, conocé el sistema por dentro.
      </p>

      <div class="reveal reveal-delay-3 mt-10 flex flex-col sm:flex-row gap-3 sm:gap-4 justify-center">
        <a :href="dashboardUrl" class="btn-primary text-base px-7 py-3.5">
          Ir a mi panel
        </a>
        <a href="/" class="btn-secondary text-base px-7 py-3.5">
          Volver al inicio
        </a>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
useHead({ title: '¡Gracias! — Reina POS', meta: [{ name: 'robots', content: 'noindex' }] })
const dashboardUrl = '/login'
</script>