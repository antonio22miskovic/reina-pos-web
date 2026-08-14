<template>
  <section class="relative overflow-hidden">
    <!-- Fondo mesh gradient -->
    <div class="absolute inset-0 bg-reina-mesh pointer-events-none" aria-hidden="true" />

    <!-- Blobs decorativos con parallax sutil -->
    <div
      ref="blob1"
      class="absolute top-20 -left-20 w-72 h-72 bg-reina-primary-300 rounded-full mix-blend-multiply opacity-40 blur-3xl pointer-events-none"
      aria-hidden="true"
    />
    <div
      ref="blob2"
      class="absolute top-40 -right-20 w-80 h-80 bg-reina-accent-300 rounded-full mix-blend-multiply opacity-40 blur-3xl pointer-events-none"
      aria-hidden="true"
    />

    <div class="container-page relative pt-16 sm:pt-24 lg:pt-32 pb-20 sm:pb-28">
      <div class="max-w-4xl mx-auto text-center">
        <span class="eyebrow reveal">Software de punto de venta · Licencia de por vida</span>

        <h1 class="h1 reveal reveal-delay-1 mt-4">
          Cobra en
          <span class="gradient-text">3 segundos.</span><br />
          Inventario exacto al instante.<br />
          <span class="block mt-2">Reportes que sí te dicen cuánto ganaste hoy.</span>
        </h1>

        <p class="lead reveal reveal-delay-2 mt-6 sm:mt-8 max-w-2xl mx-auto">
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

        <p class="reveal reveal-delay-4 mt-6 text-sm text-reina-dark-500">
          ✓ Pago único · ✓ 30 días de prueba · ✓ Soporte en español
        </p>
      </div>

      <!-- Demo visual placeholder (será reemplazado por el video real) -->
      <div class="reveal reveal-delay-4 mt-12 sm:mt-16 max-w-5xl mx-auto">
        <div class="card overflow-hidden border-reina-dark-100 bg-reina-dark-900 shadow-reina-card">
          <div class="aspect-video flex items-center justify-center bg-reina-gradient-soft relative">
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

// Parallax sutil solo en desktop y solo si el usuario no pidió reduced-motion.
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