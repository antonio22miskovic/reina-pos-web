<template>
  <div class="min-h-screen bg-reina-gradient-soft">
    <!-- Top bar -->
    <header class="border-b border-reina-dark-100 bg-white/80 backdrop-blur-md">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <NuxtLink to="/" class="flex items-center gap-2">
          <div class="h-9 w-9 rounded-xl bg-reina-gradient flex items-center justify-center">
            <span class="text-white font-display font-extrabold">R</span>
          </div>
          <span class="font-display font-extrabold text-reina-dark-900">Reina POS</span>
        </NuxtLink>
        <div class="flex items-center gap-3">
          <span class="hidden sm:inline text-sm text-reina-dark-600">{{ user?.email }}</span>
          <button
            type="button"
            class="btn-ghost text-sm py-2 px-4"
            @click="onLogout"
          >
            Salir
          </button>
        </div>
      </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
      <div>
        <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-reina-dark-900">
          Hola, <span class="gradient-text">{{ user?.name?.split(' ')[0] }}</span>
        </h1>
        <p class="text-reina-dark-600 mt-2">Acá está tu licencia de Reina POS.</p>
      </div>

      <div v-if="license" class="card p-6 sm:p-8">
        <div class="flex items-start justify-between gap-4 flex-wrap">
          <div>
            <span
              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider"
              :class="license.is_lifetime ? 'bg-reina-accent-100 text-reina-accent-700' : 'bg-reina-primary-100 text-reina-primary-700'"
            >
              {{ statusLabel }}
            </span>
            <h2 class="font-display text-2xl font-bold text-reina-dark-900 mt-3">
              {{ license.plan_name }}
            </h2>
            <p v-if="!license.is_lifetime && daysRemaining !== null" class="text-sm text-reina-dark-600 mt-1">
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
          <p class="mt-2 text-xs text-reina-dark-500">
            Guardá esta clave en un lugar seguro. La vas a necesitar para activar Reina POS en tu equipo.
          </p>
        </div>

        <div v-if="!license.is_lifetime" class="mt-8 pt-6 border-t border-reina-dark-100">
          <h3 class="font-display font-bold text-reina-dark-900 mb-2">
            ¿Querés usarla para siempre?
          </h3>
          <p class="text-sm text-reina-dark-600 mb-4">
            Comprá la licencia de por vida y te bonificamos los días restantes del trial.
          </p>
          <button type="button" class="btn-primary" disabled>
            Próximamente: pagar licencia
          </button>
          <p class="mt-2 text-xs text-reina-dark-500">
            Disponible en Fase 3.
          </p>
        </div>
      </div>

      <div v-else class="card p-6 sm:p-8 text-center">
        <h3 class="font-display font-bold text-reina-dark-900 mb-2">Sin licencia activa</h3>
        <p class="text-reina-dark-600 text-sm">Contactá a soporte si pensás que es un error.</p>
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

// Refresca la licencia desde la API al cargar.
onMounted(async () => {
  try {
    const fresh = await request<typeof license.value>('/me/license')
    if (fresh) auth.license = fresh
  } catch {
    // token expirado o sin red → mantenemos lo del store
  }
})
</script>