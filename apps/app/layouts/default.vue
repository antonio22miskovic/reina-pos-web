<template>
    <div class="min-h-screen flex flex-col bg-surface-100">
        <main class="flex-1">
            <slot />
        </main>
        <CookieBanner />
    </div>
</template>

<script setup lang="ts">
useHead({
    meta: [
        { name: 'robots', content: 'noindex, nofollow' },
    ],
})
</script>