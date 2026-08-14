<template>
  <section id="cta-final" class="section relative overflow-hidden">
    <!-- Fondo con gradient animado -->
    <div class="absolute inset-0 bg-reina-gradient pointer-events-none" aria-hidden="true" />
    <div class="absolute inset-0 bg-reina-mesh opacity-30 pointer-events-none" aria-hidden="true" />

    <div class="container-page relative text-center">
      <span class="eyebrow reveal text-white/90">Tu próxima caja, más rápida</span>
      <h2 class="h2 reveal reveal-delay-1 text-white mt-4">
        Empezá hoy. <br class="sm:hidden" />Cobrá mañana.
      </h2>
      <p class="reveal reveal-delay-2 text-lg sm:text-xl text-white/90 leading-relaxed mt-6 max-w-2xl mx-auto">
        30 días completos. Sin tarjeta. Si te sirve, comprás la licencia y queda tuya para siempre.
      </p>

      <div class="reveal reveal-delay-3 mt-10 flex flex-col sm:flex-row gap-3 sm:gap-4 justify-center">
        <a
          :href="registerUrl"
          class="btn text-reina-primary-700 bg-white hover:bg-reina-dark-50 text-base sm:text-lg px-8 py-4 shadow-2xl"
          @click="trackCta('final_primary')"
        >
          Quiero mis 30 días gratis
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
          </svg>
        </a>
        <a
          :href="lifetimeUrl"
          class="btn text-white bg-transparent border-2 border-white/40 hover:bg-white/10 text-base sm:text-lg px-8 py-4"
          @click="trackCta('final_secondary')"
        >
          Comprar licencia de por vida
        </a>
      </div>

      <p class="reveal reveal-delay-4 mt-6 text-sm text-white/80">
        ✓ Sin tarjeta · ✓ Soporte en español · ✓ Pago único
      </p>
    </div>
  </section>
</template>

<script setup lang="ts">
const { track } = useTracking()
const trackCta = (id: string) => track({ event_name: 'cta_click', properties: { cta_id: id, location: 'cta_final' } })

// Apuntan al futuro dashboard de la app (Fase 2).
const registerUrl = '/register'
const lifetimeUrl = '/register?plan=lifetime'
</script>