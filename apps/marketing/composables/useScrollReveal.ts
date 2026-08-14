/**
 * useScrollReveal — IntersectionObserver wrapper para animaciones on-scroll.
 *
 * Aplica la clase `is-visible` a todos los elementos con `.reveal` cuando entran en viewport.
 * Respet a `prefers-reduced-motion` automáticamente.
 */
export const useScrollReveal = (options: IntersectionObserverInit = {}) => {
  if (import.meta.server) return

  const defaultOptions: IntersectionObserverInit = {
    threshold: 0.15,
    rootMargin: '0px 0px -80px 0px',
    ...options,
  }

  let observer: IntersectionObserver | null = null

  const reveal = (el: Element) => {
    el.classList.add('is-visible')
    observer?.unobserve(el)
  }

  onMounted(() => {
    // reduced-motion: mostrar todo inmediatamente.
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.querySelectorAll('.reveal').forEach((el) => el.classList.add('is-visible'))
      return
    }

    observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) reveal(entry.target)
      })
    }, defaultOptions)

    // Observa todos los elementos con `.reveal` que aún no están visibles.
    document.querySelectorAll('.reveal:not(.is-visible)').forEach((el) => observer!.observe(el))
  })

  onBeforeUnmount(() => {
    observer?.disconnect()
    observer = null
  })
}