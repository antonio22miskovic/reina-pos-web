<template>
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="opacity-0 translate-y-4"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="visible"
            role="dialog"
            aria-live="polite"
            aria-label="Aviso de cookies"
            class="fixed bottom-4 left-4 right-4 sm:left-6 sm:right-auto sm:bottom-6 sm:max-w-md z-50"
        >
            <div class="card p-5 sm:p-6 shadow-reina-card border-reina-dark-100">
                <h3 class="font-display font-bold text-reina-primary-900 mb-1 text-base">Usamos cookies</h3>
                <p class="text-sm text-reina-primary-700 leading-relaxed mb-4">
                    Usamos cookies estrictamente necesarias (sesión, CSRF) y opcionales (analíticas anónimas). No compartimos datos con terceros.
                    <a href="https://reina-pos.com/legal/privacidad" class="text-reina-primary-700 underline font-semibold">Más información</a>
                </p>
                <div class="flex flex-col sm:flex-row gap-2">
                    <button type="button" class="btn-primary text-sm py-2.5 px-4 w-full sm:w-auto" @click="accept">Aceptar todas</button>
                    <button type="button" class="btn-ghost text-sm py-2.5 px-4 w-full sm:w-auto" @click="reject">Solo necesarias</button>
                </div>
            </div>
        </div>
    </Transition>
</template>

<script setup lang="ts">
const COOKIE_NAME = 'reina_cookies_consent'
const visible = ref(false)

onMounted(() => {
    if (typeof document === 'undefined') return
    const consent = document.cookie.match(new RegExp(`(?:^|; )${COOKIE_NAME}=([^;]*)`))
    if (!consent) {
        setTimeout(() => (visible.value = true), 1500)
    }
})

const setConsent = (value: 'all' | 'necessary') => {
    if (typeof document === 'undefined') return
    document.cookie = `${COOKIE_NAME}=${value}; max-age=${60 * 60 * 24 * 180}; path=/; SameSite=Lax`
    visible.value = false
}

const accept = () => setConsent('all')
const reject = () => setConsent('necessary')
</script>