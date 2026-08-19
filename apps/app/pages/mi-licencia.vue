<template>
  <div class="min-h-screen bg-surface-100">
    <!-- Top bar -->
    <header class="border-b border-surface-200 bg-reina-primary-900 text-white">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <NuxtLink to="/" class="flex items-center gap-2">
          <img src="/reina-pos-logo.svg" alt="Reina POS" class="h-9 w-auto" />
        </NuxtLink>
        <div class="flex items-center gap-3">
          <span class="hidden sm:inline text-sm text-surface-300">{{ user?.email }}</span>
          <button
            type="button"
            class="text-sm font-semibold text-surface-200 hover:text-reina-accent-400 transition-colors py-2 px-3"
            @click="onLogout"
          >
            Salir
          </button>
        </div>
      </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
      <div>
        <h1 class="font-display text-3xl sm:text-4xl font-bold text-reina-primary-900">
          Hola, <span class="text-reina-accent-600">{{ user?.name?.split(' ')[0] }}</span>
        </h1>
        <p class="text-reina-primary-700 mt-2">Acá está tu licencia de Reina POS.</p>
      </div>

      <div v-if="license" class="card p-6 sm:p-8">
        <div class="flex items-start justify-between gap-4 flex-wrap">
          <div>
            <span
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-[0.15em]"
              :class="license.is_lifetime
                ? 'bg-reina-accent-100 text-reina-accent-700'
                : 'bg-reina-primary-100 text-reina-primary-700'"
            >
              {{ statusLabel }}
            </span>
            <h2 class="font-display text-2xl font-bold text-reina-primary-900 mt-3">
              {{ license.plan_name }}
            </h2>
            <p v-if="!license.is_lifetime && daysRemaining !== null" class="text-sm text-reina-primary-700 mt-1">
              {{ daysRemaining }} días restantes
            </p>
          </div>
        </div>

        <div class="mt-6">
          <label for="license-key" class="label">Tu clave de licencia</label>
          <div class="flex flex-col sm:flex-row gap-2">
            <input
              id="license-key"
              :value="license.key"
              class="input font-mono text-sm"
              readonly
              @focus="($event.target as HTMLInputElement).select()"
            />
            <button
              type="button"
              class="btn-secondary text-sm whitespace-nowrap"
              :class="copied ? 'border-green-500 text-green-700' : ''"
              @click="onCopy"
            >
              <span v-if="copied">✓ Copiada</span>
              <span v-else>Copiar clave</span>
            </button>
          </div>
          <p class="mt-2 text-xs text-reina-primary-600">
            Guardá esta clave en un lugar seguro. La vas a necesitar para activar Reina POS en tu equipo.
          </p>
        </div>

        <div v-if="!license.is_lifetime" class="mt-8 pt-6 border-t border-surface-200">
          <h3 class="font-display font-bold text-reina-primary-900 mb-2">
            ¿Querés usarla para siempre?
          </h3>
          <p class="text-sm text-reina-primary-700 mb-4">
            Comprá la licencia de por vida y te bonificamos los días restantes del trial.
          </p>
          <NuxtLink to="/billing/upgrade" class="btn-primary inline-flex">
            Comprar licencia de por vida
          </NuxtLink>
        </div>

        <!-- Fase 7: Primeros pasos (sólo para lifetime o trial activo) -->
        <div v-if="license.is_lifetime || license.status === 'active'" class="mt-8 pt-6 border-t border-surface-200">
          <h3 class="font-display font-bold text-reina-primary-900 mb-2">
            ¿Listo para empezar?
          </h3>
          <p class="text-sm text-reina-primary-700 mb-4">
            Seguimos estos 3 pasos para tener todo funcionando en menos de 10 minutos.
          </p>
          <NuxtLink to="/onboarding" class="btn-primary inline-flex">
            Ver primeros pasos
          </NuxtLink>
        </div>
      </div>

      <div v-else class="card p-6 sm:p-8 text-center">
        <h3 class="font-display font-bold text-reina-primary-900 mb-2">Sin licencia activa</h3>
        <p class="text-reina-primary-700 text-sm">Contactá a soporte si pensás que es un error.</p>
      </div>
    </main>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: false })

const { request } = useApi()
const { logout } = useAuth()
const router = useRouter()
const auth = useAuthStore()

const user = computed(() => auth.user)
const license = computed(() => auth.license)
const daysRemaining = computed(() => auth.licenseDaysRemaining)
const statusLabel = computed(() => {
  if (!license.value) return ''
  if (license.value.is_lifetime) return 'De por vida'
  if (license.value.status === 'active') return 'Trial activo'
  return license.value.status
})

const copied = ref(false)
const onCopy = async () => {
  if (!license.value?.key) return
  try {
    await navigator.clipboard.writeText(license.value.key)
    copied.value = true
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    // fallback: select input
  }
}

const onLogout = async () => {
  await logout()
  await router.push('/login')
}

onMounted(async () => {
  try {
    const fresh = await request<typeof license.value>('/me/license')
    if (fresh) auth.license = fresh
  } catch {
    // token expirado o sin red → mantenemos lo del store
  }
})
</script>