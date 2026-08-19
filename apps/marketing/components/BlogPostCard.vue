<template>
    <article class="card p-6 sm:p-8 hover:shadow-reina-glow transition-shadow duration-300 flex flex-col">
        <span class="eyebrow">{{ post.category }}</span>
        <h2 class="font-display text-2xl font-bold text-reina-primary-900 mt-2 mb-2 leading-tight">
            <NuxtLink :to="post._path" class="hover:text-reina-accent-600 transition-colors">
                {{ post.title }}
            </NuxtLink>
        </h2>
        <p class="text-reina-dark-600 leading-relaxed text-sm flex-1 mb-4">
            {{ post.description }}
        </p>
        <div class="flex items-center justify-between text-xs text-reina-dark-500">
            <span>{{ formatDate(post.date) }}</span>
            <span>{{ post.readTime || 5 }} min de lectura</span>
        </div>
    </article>
</template>

<script setup lang="ts">
defineProps<{ post: any }>()

const formatDate = (d: string) => {
    if (!d) return ''
    const dt = new Date(d)
    return dt.toLocaleDateString('es-ES', { year: 'numeric', month: 'long', day: 'numeric' })
}
</script>