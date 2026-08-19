<template>
    <div class="min-h-screen bg-reina-gradient-soft">
        <!-- Top bar -->
        <header class="bg-reina-primary-900 text-white">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <NuxtLink to="/mi-licencia" class="flex items-center gap-2">
                    <img src="/reina-pos-logo.svg" alt="Reina POS" class="h-9 w-auto" />
                </NuxtLink>
                <NuxtLink to="/mi-licencia" class="text-sm text-surface-300 hover:text-reina-accent-400">
                    ← Volver a mi licencia
                </NuxtLink>
            </div>
        </header>

        <main class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
            <header>
                <span class="eyebrow">Primeros pasos</span>
                <h1 class="font-display text-3xl sm:text-4xl font-bold text-reina-primary-900 mt-2">
                    Activá <span class="text-reina-accent-600">Reina POS</span> en 3 pasos
                </h1>
                <p class="text-reina-primary-700 mt-3 text-base sm:text-lg leading-relaxed">
                    Estos son los pasos para empezar a usar el sistema con tu licencia.
                </p>
            </header>

            <!-- Paso 1: Descargar -->
            <OnboardingStepCard
                :step="1"
                title="Descargá el instalador"
                description="El archivo pesa ~50 MB. El enlace de descarga es válido por 24 horas y se puede usar una sola vez. Si expiró, generá uno nuevo desde tu panel."
            >
                <button
                    type="button"
                    class="btn-primary"
                    :disabled="downloading"
                    @click="onDownload"
                >
                    <span v-if="downloading">Generando enlace…</span>
                    <span v-else>Descargar Reina POS</span>
                </button>
                <p v-if="downloadError" class="text-red-600 text-sm mt-2">{{ downloadError }}</p>
            </OnboardingStepCard>

            <!-- Paso 2: Activar -->
            <OnboardingStepCard
                :step="2"
                title="Activá tu licencia"
                description="Abrí Reina POS, andá a Configuración → Licencia e ingresá la clave de abajo. Es la misma que te llegó por email al confirmar el pago."
            >
                <div class="bg-surface-100 rounded-xl p-4 flex items-center gap-3">
                    <code class="font-mono text-sm text-reina-primary-900 flex-1 break-all select-all">
                        {{ license?.key || '—' }}
                    </code>
                    <button
                        type="button"
                        class="btn-secondary text-sm py-2 px-4 shrink-0"
                        :class="copied ? 'border-green-500 text-green-700' : ''"
                        @click="onCopy"
                    >
                        <span v-if="copied">✓ Copiada</span>
                        <span v-else>Copiar</span>
                    </button>
                </div>
            </OnboardingStepCard>

            <!-- Paso 3: Configurar primera caja -->
            <OnboardingStepCard
                :step="3"
                title="Configurá tu primera caja"
                description="Una vez activado, andá a Caja → Modo prueba y simulá una venta. Esto te permite verificar tickets, impresión y reportes antes de abrir al público."
            >
                <a
                    href="https://docs.reina-pos.com/primeros-pasos"
                    target="_blank"
                    rel="noopener"
                    class="btn-secondary text-sm"
                >
                    Ver guía de primeros pasos
                </a>
            </OnboardingStepCard>

            <!-- Soporte -->
            <div class="card p-6 bg-reina-primary-900 text-white text-center">
                <h3 class="font-display text-xl font-bold mb-2">¿Necesitás ayuda?</h3>
                <p class="text-surface-200 text-sm mb-4">
                    Respondé este email o escribinos por WhatsApp.
                </p>
                <a
                    href="https://wa.me/584140000000"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 bg-reina-accent-500 text-reina-primary-900 font-bold px-5 py-2.5 rounded-full hover:bg-reina-accent-400 transition-colors"
                >
                    Hablar por WhatsApp
                </a>
            </div>
        </main>
    </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: false })
useHead({ title: 'Primeros pasos · Reina POS', meta: [{ name: 'robots', content: 'noindex' }] })

const auth = useAuthStore()
const { startDownload } = useDownload()

const license = computed(() => auth.license)
const downloading = ref(false)
const downloadError = ref<string | null>(null)
const copied = ref(false)

const onDownload = async () => {
    downloadError.value = null
    downloading.value = true
    try {
        await startDownload()
    } catch (err: any) {
        downloadError.value = err?.message ?? 'No pudimos generar el enlace. Intentá de nuevo.'
    } finally {
        downloading.value = false
    }
}

const onCopy = async () => {
    if (!license.value?.key) return
    try {
        await navigator.clipboard.writeText(license.value.key)
        copied.value = true
        setTimeout(() => (copied.value = false), 2000)
    } catch {
        // silencioso
    }
}
</script>