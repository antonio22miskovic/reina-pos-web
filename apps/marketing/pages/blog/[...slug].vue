<template>
    <div>
        <article class="section bg-white">
            <div class="container-page max-w-3xl">
                <NuxtLink to="/blog" class="text-sm text-reina-dark-500 hover:text-reina-primary-700">← Blog</NuxtLink>
                <header class="mt-4 mb-8">
                    <span class="eyebrow">{{ post?.category || 'Artículo' }}</span>
                    <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-reina-primary-900 mt-3 leading-tight">
                        {{ post?.title }}
                    </h1>
                    <p class="text-reina-dark-600 mt-4 text-base sm:text-lg leading-relaxed">
                        {{ post?.description }}
                    </p>
                    <div class="flex gap-4 mt-4 text-xs text-reina-dark-500">
                        <span v-if="post?.date">{{ formatDate(post.date) }}</span>
                        <span v-if="post?.readTime">· {{ post.readTime }} min de lectura</span>
                    </div>
                </header>

                <div class="prose prose-reina max-w-none">
                    <ContentRenderer :value="post" />
                </div>

                <div class="mt-12 pt-8 border-t border-reina-dark-100 text-center">
                    <p class="text-reina-dark-600 mb-4">¿Te sirvió este artículo?</p>
                    <a href="/register" class="btn-primary">Probar Reina POS gratis 30 días</a>
                </div>
            </div>
        </article>
    </div>
</template>

<script setup lang="ts">
const route = useRoute()
const path = computed(() => route.path as string)

const { data: post } = await useAsyncData(`blog-${path.value}`, () =>
    queryContent(path.value).findOne()
)

useHead(() => ({
    title: post.value?.title ? `${post.value.title} — Blog Reina POS` : 'Blog — Reina POS',
    meta: [
        {
            name: 'description',
            content: post.value?.description || 'Artículo del blog de Reina POS.',
        },
    ],
}))

const formatDate = (d: string) => {
    if (!d) return ''
    return new Date(d).toLocaleDateString('es-ES', { year: 'numeric', month: 'long', day: 'numeric' })
}
</script>