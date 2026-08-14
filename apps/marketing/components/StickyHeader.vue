<template>
  <header
    class="fixed inset-x-0 top-0 z-40 transition-all duration-300"
    :class="scrolled
      ? 'bg-reina-primary-900/95 backdrop-blur-md shadow-lg border-b border-reina-primary-800'
      : 'bg-transparent'"
  >
    <div class="container-page flex h-16 sm:h-20 items-center justify-between gap-4">
      <NuxtLink to="/" class="flex items-center group" aria-label="Inicio Reina POS">
        <!-- Mobile: sólo el icono -->
        <img
          src="/icon-r-corona.svg"
          alt=""
          class="h-9 sm:hidden"
          aria-hidden="true"
        />
        <!-- Desktop: wordmark completo -->
        <img
          src="/reina-pos-logo.svg"
          alt="Reina POS"
          class="hidden sm:block h-9 lg:h-10 w-auto"
        />
      </NuxtLink>

      <nav class="hidden md:flex items-center gap-7 text-sm font-semibold transition-colors"
           :class="scrolled ? 'text-surface-200' : 'text-reina-primary-700'">
        <a href="#features" class="hover:text-reina-accent-400 transition-colors">Funciones</a>
        <a href="#pricing" class="hover:text-reina-accent-400 transition-colors">Precios</a>
        <a href="#faq" class="hover:text-reina-accent-400 transition-colors">FAQ</a>
        <a href="/blog" class="hover:text-reina-accent-400 transition-colors">Blog</a>
      </nav>

      <div class="flex items-center gap-2 sm:gap-3">
        <a
          :href="loginUrl"
          class="hidden sm:inline-flex btn-ghost text-sm py-2 px-4"
          :class="scrolled ? 'text-white hover:bg-white/10' : ''"
        >
          Ingresar
        </a>
        <a
          href="#cta-final"
          class="btn-primary text-sm sm:text-base py-2.5 px-4 sm:px-6"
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