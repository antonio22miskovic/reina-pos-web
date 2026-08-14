<template>
  <section class="section bg-white">
    <div class="container-page">
      <div class="max-w-3xl mx-auto text-center mb-12 sm:mb-16">
        <span class="eyebrow reveal">El problema que todos conocen</span>
        <h2 class="h2 reveal reveal-delay-1">
          Si te suena familiar, <span class="gradient-text">no estás solo</span>
        </h2>
      </div>

      <div class="grid gap-6 sm:gap-8 md:grid-cols-3 max-w-5xl mx-auto">
        <div
          v-for="(pain, i) in pains"
          :key="pain.title"
          class="reveal card p-6 sm:p-8 hover:shadow-reina-glow transition-shadow duration-300"
          :class="`reveal-delay-${i + 1}`"
        >
          <div class="h-12 w-12 rounded-xl bg-red-100 flex items-center justify-center mb-5">
            <component :is="pain.icon" class="w-6 h-6 text-red-600" aria-hidden="true" />
          </div>
          <h3 class="font-display text-xl font-bold text-reina-dark-900 mb-2">{{ pain.title }}</h3>
          <p class="text-reina-dark-600 leading-relaxed">{{ pain.description }}</p>
        </div>
      </div>

      <!-- Separador / solución -->
      <div class="reveal mt-16 sm:mt-20 max-w-3xl mx-auto text-center">
        <div class="inline-flex h-14 w-14 rounded-2xl bg-reina-gradient items-center justify-center shadow-reina-glow mb-5">
          <svg class="w-7 h-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
          </svg>
        </div>
        <h3 class="h3 text-reina-dark-900">
          <span class="gradient-text">Reina POS</span> corre local en tu equipo: caja instantánea, inventario sincronizado y reportes en vivo.
        </h3>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { h } from 'vue'

const IconClock = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z' }),
])
const IconBox = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4' }),
])
const IconChart = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z' }),
])

const pains = [
  {
    title: 'Tu caja se queda lenta',
    description: 'Perdés tiempo contando lo que ya vendiste. La fila crece y tus clientes se van.',
    icon: IconClock,
  },
  {
    title: 'No sabés qué tenés',
    description: 'Inventario desactualizado, productos que se pierden sin que te enteres.',
    icon: IconBox,
  },
  {
    title: 'Ganancias a ciegas',
    description: 'Nunca sabés cuánto ganaste hasta que es tarde y ya no podés hacer nada.',
    icon: IconChart,
  },
]
</script>