<template>
  <section class="section bg-white">
    <div class="container-page max-w-3xl">
      <span class="eyebrow reveal">Blog</span>
      <h1 class="h1 reveal reveal-delay-1 mt-3">
        Guías para <span class="gradient-text">vender más</span>
      </h1>
      <p class="lead reveal reveal-delay-2 mt-4">
        Consejos prácticos para comercios que quieren crecer con sistemas simples.
      </p>

      <div class="reveal reveal-delay-3 mt-12 grid gap-6 sm:grid-cols-2">
        <article
          v-for="post in posts"
          :key="post.slug"
          class="card p-6 hover:shadow-reina-glow hover:-translate-y-1 transition-all duration-300"
        >
          <span class="text-xs font-bold uppercase tracking-wider text-reina-primary-700">{{ post.category }}</span>
          <h2 class="font-display text-xl font-bold text-reina-dark-900 mt-2 mb-3">
            <a :href="`/blog/${post.slug}`" class="hover:text-reina-primary-700 transition-colors">
              {{ post.title }}
            </a>
          </h2>
          <p class="text-reina-dark-600 text-sm leading-relaxed">{{ post.excerpt }}</p>
          <p class="text-xs text-reina-dark-500 mt-4">{{ post.readTime }} min de lectura</p>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
useHead({
  title: 'Blog — Reina POS',
  meta: [{ name: 'description', content: 'Guías y consejos prácticos para comercios que quieren escalar con sistemas simples.' }],
})

// Placeholder — los artículos reales se crean en Fase 8.
const posts = [
  { slug: 'como-elegir-un-pos', title: 'Cómo elegir un sistema POS para tu negocio', category: 'Guía', excerpt: '5 preguntas que tenés que hacerte antes de invertir en un sistema de punto de venta.', readTime: 6 },
  { slug: 'gestion-inventario-bodegas', title: 'Gestión de inventario en bodegas: lo esencial', category: 'Operaciones', excerpt: 'Métodos simples para que nunca más te falte lo que más vendés.', readTime: 5 },
  { slug: 'pos-vs-suscripciones', title: 'Reina POS vs. suscripciones mensuales: la matemática', category: 'Negocios', excerpt: 'Por qué pagar una vez suele ser mejor que pagar todos los meses.', readTime: 4 },
]
</script>