<template>
  <section id="features" class="section bg-surface-100">
    <div class="container-page">
      <div class="max-w-3xl mx-auto text-center mb-12 sm:mb-16">
        <span class="eyebrow reveal">Todo lo que necesitás</span>
        <h2 class="h2 reveal reveal-delay-1">
          Un POS que <span class="gradient-text">trabaja como vos</span>
        </h2>
        <p class="lead reveal reveal-delay-2 mt-4">
          Diseñado para comercios que necesitan velocidad, control y reportes reales.
        </p>
      </div>

      <div class="grid gap-6 sm:gap-8 sm:grid-cols-2 lg:grid-cols-3 max-w-6xl mx-auto">
        <div
          v-for="(feature, i) in features"
          :key="feature.title"
          class="reveal card p-6 sm:p-7 hover:shadow-reina-glow hover:-translate-y-1 transition-all duration-300"
          :class="`reveal-delay-${(i % 4) + 1}`"
        >
          <div class="h-12 w-12 rounded-xl bg-reina-primary-900 flex items-center justify-center mb-5 shadow-reina-glow">
            <component :is="feature.icon" class="w-6 h-6 text-reina-accent-400" aria-hidden="true" />
          </div>
          <h3 class="font-display text-xl font-bold text-reina-primary-900 mb-2">{{ feature.title }}</h3>
          <p class="text-reina-primary-800 leading-relaxed text-sm sm:text-base">{{ feature.description }}</p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { h } from 'vue'

const IconBolt = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M13 10V3L4 14h7v7l9-11h-7z' }),
])
const IconCube = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4' }),
])
const IconChart = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z' }),
])
const IconUsers = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z' }),
])
const IconShield = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z' }),
])
const IconOffline = () => h('svg', { fill: 'none', viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '2' }, [
  h('path', { 'stroke-linecap': 'round', 'stroke-linejoin': 'round', d: 'M18.364 5.636a9 9 0 010 12.728M5.636 18.364a9 9 0 010-12.728M12 9v4m0 4h.01' }),
])

const features = [
  { title: 'Cobro ultrarrápido', description: 'Atendé más clientes por hora. Interfaz optimizada para usar con teclado y lector de códigos.', icon: IconBolt },
  { title: 'Inventario en tiempo real', description: 'Cada venta actualiza tu stock al instante. Sin recuentos manuales.', icon: IconCube },
  { title: 'Reportes que sí sirven', description: 'Ventas del día, productos top, márgenes. Entendé tu negocio en una pantalla.', icon: IconChart },
  { title: 'Multiusuario y roles', description: 'Cajeros, supervisores, dueños. Cada quien con sus permisos.', icon: IconUsers },
  { title: 'Datos seguros y tuyos', description: 'Funciona local en tu equipo. Tus datos quedan contigo, no en la nube de otro.', icon: IconShield },
  { title: 'Funciona sin internet', description: 'Cobrá siempre, con o sin conexión. Cuando vuelve la red, sincroniza solo.', icon: IconOffline },
]
</script>