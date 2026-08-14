<template>
  <section id="pricing" class="section bg-white">
    <div class="container-page">
      <div class="max-w-3xl mx-auto text-center mb-12 sm:mb-16">
        <span class="eyebrow reveal">Precios simples</span>
        <h2 class="h2 reveal reveal-delay-1">
          Pagás una vez. <span class="gradient-text">Usás para siempre.</span>
        </h2>
        <p class="lead reveal reveal-delay-2 mt-4">
          Pagás una vez lo que otras herramientas te cobran en 3 meses.
        </p>
      </div>

      <div class="grid gap-6 lg:gap-8 lg:grid-cols-2 max-w-4xl mx-auto">
        <!-- Trial -->
        <div class="reveal card p-7 sm:p-9 hover:shadow-reina-glow transition-shadow duration-300">
          <div class="flex items-baseline justify-between mb-2">
            <h3 class="font-display text-2xl font-bold text-reina-primary-900">Prueba 30 días</h3>
            <span class="text-xs font-bold uppercase tracking-[0.15em] text-reina-primary-600">Recomendado</span>
          </div>
          <p class="text-reina-primary-800 mb-6">Probá todo el sistema sin límite. Sin tarjeta.</p>

          <div class="flex items-baseline gap-2 mb-7">
            <span class="font-display text-5xl sm:text-6xl font-bold text-reina-primary-900">$0</span>
            <span class="text-reina-primary-600">/ 30 días</span>
          </div>

          <ul class="space-y-3 mb-7">
            <li v-for="item in trialFeatures" :key="item" class="flex gap-3 text-sm text-reina-primary-800">
              <svg class="w-5 h-5 text-reina-accent-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
              <span>{{ item }}</span>
            </li>
          </ul>

          <a
            href="#cta-final"
            class="btn-dark w-full text-base"
            @click="trackCta('pricing_trial')"
          >
            Empezar gratis
          </a>
        </div>

        <!-- Lifetime (highlight dorado) -->
        <div class="reveal reveal-delay-2 relative card p-7 sm:p-9 border-2 border-reina-accent-500 shadow-reina-glow lg:scale-105 lg:z-10 bg-gradient-to-br from-white via-reina-accent-50 to-white">
          <div class="absolute -top-3 left-1/2 -translate-x-1/2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-[0.15em] bg-reina-accent-500 text-reina-primary-900 shadow-reina-glow">
              Más popular
            </span>
          </div>

          <div class="flex items-baseline justify-between mb-2">
            <h3 class="font-display text-2xl font-bold text-reina-primary-900">Licencia de por vida</h3>
          </div>
          <p class="text-reina-primary-800 mb-6">Pago único. Sin suscripciones. Actualizaciones incluidas.</p>

          <div class="flex items-baseline gap-2 mb-7">
            <span class="font-display text-5xl sm:text-6xl font-bold gradient-text">$149</span>
            <span class="text-reina-primary-600">/ una vez</span>
          </div>

          <ul class="space-y-3 mb-7">
            <li v-for="item in lifetimeFeatures" :key="item" class="flex gap-3 text-sm text-reina-primary-800">
              <svg class="w-5 h-5 text-reina-accent-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
              <span>{{ item }}</span>
            </li>
          </ul>

          <a
            href="#cta-final"
            class="btn-primary w-full text-base"
            @click="trackCta('pricing_lifetime')"
          >
            Comprar licencia
          </a>
        </div>
      </div>

      <p class="reveal mt-10 text-center text-sm text-reina-primary-700">
        🛡️ 30 días de prueba. Si no te sirve, te devolvemos el tiempo.
      </p>
    </div>
  </section>
</template>

<script setup lang="ts">
const { track } = useTracking()
const trackCta = (id: string) => track({ event_name: 'cta_click', properties: { cta_id: id, location: 'pricing' } })

const trialFeatures = [
  'Todas las funciones activas',
  'Catálogo ilimitado',
  'Soporte por email y WhatsApp',
  '1 licencia por usuario',
  'Actualizaciones durante el trial',
]

const lifetimeFeatures = [
  'Todo lo del trial, para siempre',
  'Actualizaciones de por vida',
  'Activación en 1 equipo (extensible)',
  'Soporte prioritario por email',
  'Reinstalación sin costo',
]
</script>