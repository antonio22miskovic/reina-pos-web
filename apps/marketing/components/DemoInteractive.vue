<template>
  <div class="w-full h-full p-6 sm:p-10 flex items-center justify-center">
    <!-- Mockup animado del POS (placeholder hasta tener el video real) -->
    <div class="w-full max-w-3xl bg-white rounded-2xl shadow-reina-card overflow-hidden border border-reina-dark-100">
      <!-- Header del POS -->
      <div class="bg-reina-dark-900 px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <div class="w-2.5 h-2.5 rounded-full bg-red-400" />
          <div class="w-2.5 h-2.5 rounded-full bg-yellow-400" />
          <div class="w-2.5 h-2.5 rounded-full bg-green-400" />
        </div>
        <span class="text-xs font-mono text-reina-dark-400">reina-pos · caja 01</span>
        <div class="w-12" />
      </div>

      <!-- Contenido animado -->
      <div class="grid sm:grid-cols-2 divide-x divide-reina-dark-100">
        <!-- Productos -->
        <div class="p-4 sm:p-5 space-y-2">
          <div class="text-xs font-bold uppercase tracking-wider text-reina-dark-500 mb-2">Catálogo</div>
          <div
            v-for="(p, i) in visibleProducts"
            :key="p.sku"
            class="flex items-center justify-between p-2.5 rounded-lg bg-reina-dark-50"
            :class="i === 0 ? 'animate-pulse-soft' : ''"
          >
            <div class="text-left">
              <div class="font-semibold text-sm text-reina-dark-900">{{ p.name }}</div>
              <div class="text-xs text-reina-dark-500">SKU {{ p.sku }}</div>
            </div>
            <div class="font-mono font-bold text-reina-dark-900">${{ p.price.toFixed(2) }}</div>
          </div>
        </div>

        <!-- Ticket -->
        <div class="p-4 sm:p-5 bg-reina-dark-50">
          <div class="text-xs font-bold uppercase tracking-wider text-reina-dark-500 mb-2">Ticket actual</div>
          <div class="space-y-2 mb-4">
            <div
              v-for="line in ticketLines"
              :key="line.label"
              class="flex justify-between text-sm"
            >
              <span class="text-reina-dark-700">{{ line.label }}</span>
              <span class="font-mono font-semibold text-reina-dark-900">${{ line.amount.toFixed(2) }}</span>
            </div>
          </div>
          <div class="pt-3 border-t border-reina-dark-200 flex justify-between items-center">
            <span class="font-bold text-reina-dark-900">Total</span>
            <span class="font-mono text-2xl font-extrabold gradient-text">${{ total.toFixed(2) }}</span>
          </div>
          <div class="mt-4 h-10 rounded-lg bg-reina-gradient flex items-center justify-center text-white font-bold text-sm">
            COBRAR ✓
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const products = [
  { sku: '001', name: 'Café Americano 12oz', price: 2.50 },
  { sku: '002', name: 'Croissant de Almendra', price: 3.20 },
  { sku: '003', name: 'Sándwich de Pollo', price: 5.80 },
  { sku: '004', name: 'Jugo de Naranja', price: 2.00 },
  { sku: '005', name: 'Brownie de Chocolate', price: 2.80 },
]

const visibleProducts = ref(products.slice(0, 3))

// Rotación sutil de productos visibles para dar sensación de demo viva.
let intervalId: ReturnType<typeof setInterval> | null = null
onMounted(() => {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
  let offset = 0
  intervalId = setInterval(() => {
    offset = (offset + 1) % products.length
    visibleProducts.value = [
      products[offset],
      products[(offset + 1) % products.length],
      products[(offset + 2) % products.length],
    ]
  }, 1800)
})
onBeforeUnmount(() => { if (intervalId) clearInterval(intervalId) })

const ticketLines = [
  { label: 'Café Americano 12oz × 1', amount: 2.50 },
  { label: 'Croissant × 2', amount: 6.40 },
]
const total = computed(() => ticketLines.reduce((sum, l) => sum + l.amount, 0))
</script>