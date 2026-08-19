<template>
    <section class="section bg-surface-100">
        <div class="container-page max-w-5xl">
            <div class="text-center mb-12 sm:mb-16">
                <span class="eyebrow reveal">Blog</span>
                <h1 class="h1 reveal reveal-delay-1 mt-2">
                    Guías para <span class="gradient-text">vender más</span>
                </h1>
                <p class="lead reveal reveal-delay-2 mt-4 max-w-2xl mx-auto">
                    Consejos prácticos para comercios que quieren crecer con sistemas simples.
                </p>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="post in posts" :key="post._path">
                    <BlogPostCard :post="post" />
                </div>
            </div>
        </div>
    </section>
</template>

<script setup lang="ts">
useHead({
    title: 'Blog — Reina POS',
    meta: [
        {
            name: 'description',
            content: 'Guías y consejos prácticos para que tu comercio crezca con sistemas simples.',
        },
    ],
})

const { data: posts } = await useAsyncData('blog-list', () =>
    queryContent('/blog').where({ _draft: { $ne: true } }).sort({ date: -1 }).find()
)
</script>