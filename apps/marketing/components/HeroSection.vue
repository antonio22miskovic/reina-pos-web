<template>
  <section class="relative overflow-hidden bg-reina-primary-900 text-surface-100">
    <!-- Decoración de fondo -->
    <div class="absolute inset-0 bg-reina-mesh pointer-events-none opacity-50" aria-hidden="true" />
    <div
      class="absolute top-32 -left-20 w-72 h-72 bg-reina-accent-500 rounded-full opacity-15 blur-3xl pointer-events-none"
      aria-hidden="true"
    />
    <div
      class="absolute bottom-32 -right-20 w-96 h-96 bg-reina-accent-400 rounded-full opacity-10 blur-3xl pointer-events-none"
      aria-hidden="true"
    />

    <div class="container-page relative pt-16 sm:pt-24 lg:pt-32 pb-20 sm:pb-28">
      <div class="max-w-4xl mx-auto text-center">
        <span class="eyebrow reveal text-reina-accent-400">Software de punto de venta · Licencia de por vida</span>

        <h1 class="h1 reveal reveal-delay-1 mt-4 text-white">
          Cobra en
          <span class="gradient-text">3 segundos.</span><br />
          Inventario exacto al instante.<br />
          <span class="block mt-2">Reportes que sí te dicen cuánto ganaste hoy.</span>
        </h1>

        <p class="lead reveal reveal-delay-2 mt-6 sm:mt-8 max-w-2xl mx-auto text-surface-200">
          Software de punto de venta con licencia de por vida. Sin suscripciones, sin sorpresas.
          Cobra rápido, controla tu inventario y entiende tu negocio en tiempo real.
        </p>

        <div class="reveal reveal-delay-3 mt-8 sm:mt-10 flex flex-col sm:flex-row gap-3 sm:gap-4 justify-center">
          <a
            href="#cta-final"
            class="btn-primary text-base sm:text-lg px-7 sm:px-8 py-3.5 sm:py-4"
            @click="trackCta('hero_primary')"
          >
            Quiero mis 30 días gratis
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
          </a>
          <a
            href="#pricing"
            class="btn-secondary text-base sm:text-lg px-7 sm:px-8 py-3.5 sm:py-4"
            @click="trackCta('hero_secondary')"
          >
            Comprar licencia de por vida
          </a>
        </div>

        <p class="reveal reveal-delay-4 mt-6 text-sm text-surface-300">
          ✓ Pago único · ✓ 30 días de prueba · ✓ Soporte en español
        </p>
      </div>

      <!-- Demo visual placeholder -->
      <div class="reveal reveal-delay-4 mt-12 sm:mt-16 max-w-5xl mx-auto">
        <div class="card overflow-hidden border-reina-primary-800 bg-reina-primary-950 shadow-reina-card">
          <div class="aspect-video flex items-center justify-center bg-reina-primary-900 relative">
            <DemoInteractive />
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const { track } = useTracking()
const blob1 = ref<HTMLElement | null>(null)
const blob2 = ref<HTMLElement | null>(null)

const trackCta = (ctaId: string) => {
  track({ event_name: 'cta_click', properties: { cta_id: ctaId, location: 'hero' } })
}

// Parallax sutil — deshabilitado en mobile y reduce-motion.
onMounted(() => {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
  if (window.innerWidth < 768) return

  const onScroll = () => {
    const y = Math.min(window.scrollY, 400)
    if (blob1.value) blob1.value.style.transform = `translate3d(0, ${y * 0.15}px, 0)`
    if (blob2.value) blob2.value.style.transform = `translate3d(0, ${y * -0.1}px, 0)`
  }
  window.addEventListener('scroll', onScroll, { passive: true })
  onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))
})
</script>