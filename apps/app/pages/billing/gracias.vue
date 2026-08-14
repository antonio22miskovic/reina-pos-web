<template>
  <div class="min-h-screen bg-reina-gradient-soft flex items-center justify-center px-4">
    <div class="card max-w-md w-full p-8 text-center">
      <div class="inline-flex h-16 w-16 rounded-2xl bg-reina-gradient items-center justify-center shadow-reina-glow mb-6">
        <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
      </div>

      <template v-if="isManual">
        <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-reina-dark-900 mb-3">
          ¡Pago enviado!
        </h1>
        <p class="text-reina-dark-600 mb-6">
          Revisaremos tu pago en menos de <strong>24 horas hábiles</strong>.
          Te enviamos un email con tu licencia apenas lo aprobemos.
        </p>
      </template>

      <template v-else>
        <h1 class="font-display text-2xl sm:text-3xl font-extrabold text-reina-dark-900 mb-3">
          ¡Pago recibido!
        </h1>
        <p class="text-reina-dark-600 mb-6">
          Tu licencia está siendo emitida. Te enviamos un email en los próximos minutos.
        </p>
      </template>

      <NuxtLink to="/mi-licencia" class="btn-primary w-full">
        Ir a mi licencia
      </NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: false })
useHead({ title: '¡Gracias! — Reina POS', meta: [{ name: 'robots', content: 'noindex' }] })

const route = useRoute()
const isManual = computed(() => route.query.manual === '1')
</script>