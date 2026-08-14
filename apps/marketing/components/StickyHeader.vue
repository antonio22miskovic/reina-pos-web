<template>
  <header
    class="fixed inset-x-0 top-0 z-40 transition-all duration-300"
    :class="scrolled ? 'bg-white/85 backdrop-blur-md shadow-sm border-b border-reina-dark-100' : 'bg-transparent'"
  >
    <div class="container-page flex h-16 sm:h-20 items-center justify-between gap-4">
      <NuxtLink to="/" class="flex items-center gap-2 group" aria-label="Inicio Reina POS">
        <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-reina-gradient flex items-center justify-center shadow-reina-glow">
          <span class="text-white font-display font-extrabold text-lg">R</span>
        </div>
        <span class="hidden sm:inline font-display font-extrabold text-lg text-reina-dark-900 group-hover:text-reina-primary-700 transition-colors">
          Reina POS
        </span>
      </NuxtLink>

      <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-reina-dark-700">
        <a href="#features" class="hover:text-reina-primary-700 transition-colors">Funciones</a>
        <a href="#pricing" class="hover:text-reina-primary-700 transition-colors">Precios</a>
        <a href="#faq" class="hover:text-reina-primary-700 transition-colors">FAQ</a>
        <a href="/blog" class="hover:text-reina-primary-700 transition-colors">Blog</a>
      </nav>

      <div class="flex items-center gap-2 sm:gap-3">
        <a
          :href="loginUrl"
          class="hidden sm:inline-flex btn-ghost text-sm py-2 px-4"
        >
          Ingresar
        </a>
        <a
          href="#cta-final"
          class="btn-primary text-sm sm:text-base py-2.5 px-4 sm:px-6 shadow-none sm:shadow-reina-glow"
          @click="onCtaClick"
        >
          Probar 30 días
        </a>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
const { track } = useTracking()
const scrolled = ref(false)
const loginUrl = '/login'

const onCtaClick = () => {
  track({
    event_name: 'cta_click',
    properties: { cta_id: 'header_primary', location: 'sticky_header' },
  })
}

onMounted(() => {
  const onScroll = () => { scrolled.value = window.scrollY > 24 }
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()
  onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))
})
</script>