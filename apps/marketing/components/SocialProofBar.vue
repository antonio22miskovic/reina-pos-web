<template>
  <section class="py-10 sm:py-14 bg-surface-100 border-y border-surface-200">
    <div class="container-page">
      <p class="reveal text-center text-xs sm:text-sm font-semibold uppercase tracking-[0.18em] text-reina-primary-600 mb-6 sm:mb-8">
        Pensado para comercios como el tuyo
      </p>

      <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8 max-w-4xl mx-auto">
        <div v-for="stat in stats" :key="stat.label" class="reveal text-center">
          <div class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-reina-primary-700">
            {{ stat.value }}
          </div>
          <div class="mt-1 sm:mt-2 text-xs sm:text-sm text-reina-primary-700 font-medium leading-tight">
            {{ stat.label }}
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const stats = [
  { value: '3s', label: 'Tiempo promedio por cobro' },
  { value: '24/7', label: 'Funciona local sin internet' },
  { value: '∞', label: 'Productos en catálogo' },
  { value: '1', label: 'Pago, sin suscripción' },
]
</script>