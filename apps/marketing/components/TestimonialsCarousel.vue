<template>
  <section class="section bg-reina-dark-50">
    <div class="container-page">
      <div class="max-w-3xl mx-auto text-center mb-12 sm:mb-16">
        <span class="eyebrow reveal">Comercios que ya escalaron</span>
        <h2 class="h2 reveal reveal-delay-1">
          Lo que dicen <span class="gradient-text">quienes ya usan Reina POS</span>
        </h2>
      </div>

      <div
        ref="trackEl"
        class="reveal flex gap-6 overflow-x-auto snap-x snap-mandatory pb-6 -mx-4 px-4 sm:-mx-6 sm:px-6 lg:mx-0 lg:px-0 scroll-smooth"
        style="scrollbar-width: none;"
        @scroll.passive="onScroll"
      >
        <article
          v-for="(t, i) in testimonials"
          :key="i"
          class="card p-6 sm:p-8 min-w-[85%] sm:min-w-[420px] lg:min-w-0 snap-center flex-1 lg:flex-initial lg:w-[420px]"
        >
          <div class="flex gap-1 mb-4 text-reina-accent-500" aria-label="5 de 5 estrellas">
            <svg v-for="n in 5" :key="n" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
              <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118l-3.366-2.447a1 1 0 00-1.176 0l-3.366 2.447c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.05 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.957z" />
            </svg>
          </div>
          <blockquote class="text-reina-dark-700 leading-relaxed mb-6">
            "{{ t.quote }}"
          </blockquote>
          <footer class="flex items-center gap-3 pt-4 border-t border-reina-dark-100">
            <div class="h-10 w-10 rounded-full bg-reina-gradient flex items-center justify-center text-white font-bold">
              {{ t.initials }}
            </div>
            <div>
              <div class="font-semibold text-reina-dark-900 text-sm">{{ t.name }}</div>
              <div class="text-xs text-reina-dark-500">{{ t.business }}</div>
            </div>
          </footer>
        </article>
      </div>

      <div v-if="testimonials.length > 1" class="flex justify-center gap-2 mt-6">
        <button
          v-for="(_, i) in testimonials"
          :key="i"
          type="button"
          :aria-label="`Ir al testimonio ${i + 1}`"
          class="h-2 rounded-full transition-all duration-300"
          :class="i === activeIndex ? 'w-8 bg-reina-primary-700' : 'w-2 bg-reina-dark-300'"
          @click="scrollTo(i)"
        />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const testimonials = [
  {
    quote: 'Antes tardaba 10 minutos en cerrar la caja. Ahora son 30 segundos. Mis cajeros ya no se quejan.',
    name: 'María Rodríguez',
    business: 'Bodega María · Caracas',
    initials: 'MR',
  },
  {
    quote: 'Lo compré por la licencia de por vida. En 4 meses ya lo amorticé comparado con mi sistema anterior.',
    name: 'Carlos Méndez',
    business: 'Ferretería El Maestro · Valencia',
    initials: 'CM',
  },
  {
    quote: 'Funciona local en mi compu. No me preocupo por internet. Eso, para mí, no tiene precio.',
    name: 'Ana Pérez',
    business: 'Café Aroma · Maracaibo',
    initials: 'AP',
  },
]

const trackEl = ref<HTMLElement | null>(null)
const activeIndex = ref(0)

const onScroll = () => {
  const el = trackEl.value
  if (!el) return
  const w = el.clientWidth
  activeIndex.value = Math.round(el.scrollLeft / w)
}

const scrollTo = (i: number) => {
  const el = trackEl.value
  if (!el) return
  el.scrollTo({ left: i * el.clientWidth, behavior: 'smooth' })
}

// Auto-advance cada 6s solo si no hay reduced-motion.
let autoId: ReturnType<typeof setInterval> | null = null
onMounted(() => {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
  autoId = setInterval(() => {
    const next = (activeIndex.value + 1) % testimonials.length
    scrollTo(next)
  }, 6000)
})
onBeforeUnmount(() => { if (autoId) clearInterval(autoId) })
</script>