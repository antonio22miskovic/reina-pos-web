<template>
  <div class="min-h-screen flex flex-col bg-white">
    <StickyHeader />
    <main class="flex-1 pt-16 sm:pt-20">
      <slot />
    </main>
    <FooterSection />
    <CookieBanner />
  </div>
</template>

<script setup lang="ts">
useScrollReveal()

const { track } = useTracking()
const route = useRoute()

// Track page_view automáticamente al cambiar de ruta.
watch(
  () => route.fullPath,
  (path) => {
    track({
      event_name: 'page_view',
      properties: { path },
    })
  },
  { immediate: true }
)
</script>