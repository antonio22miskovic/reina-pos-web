<template>
  <AuthCard>
    <h1 class="font-display text-2xl sm:text-3xl font-bold text-reina-primary-900 mb-2">
      Iniciar sesión
    </h1>
    <p class="text-reina-primary-700 text-sm mb-6">
      Ingresá a tu panel de Reina POS.
    </p>

    <form class="space-y-4" @submit.prevent="onSubmit">
      <div>
        <label for="email" class="label">Email</label>
        <input
          id="email"
          v-model="form.email"
          type="email"
          class="input"
          required
          autocomplete="email"
          placeholder="tu@email.com"
        />
      </div>

      <div>
        <label for="password" class="label">Contraseña</label>
        <input
          id="password"
          v-model="form.password"
          type="password"
          class="input"
          required
          autocomplete="current-password"
          placeholder="Tu contraseña"
        />
      </div>

      <p v-if="error" role="alert" class="text-sm text-red-600 bg-red-50 rounded-lg p-3">
        {{ error }}
      </p>

      <button type="submit" class="btn-primary w-full" :disabled="loading">
        <span v-if="loading">Ingresando…</span>
        <span v-else>Entrar</span>
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-reina-primary-700">
      ¿Sos nuevo?
      <NuxtLink to="/register" class="font-semibold text-reina-primary-700 hover:text-reina-accent-600 underline">
        Crear cuenta gratis
      </NuxtLink>
    </p>
  </AuthCard>
</template>

<script setup lang="ts">
definePageMeta({ layout: false })

const { login } = useAuth()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const loading = ref(false)
const error = ref<string | null>(null)

const onSubmit = async () => {
  error.value = null
  loading.value = true
  try {
    await login(form)
    await router.push('/mi-licencia')
  } catch (err: any) {
    error.value = err?.message ?? 'No pudimos iniciar sesión.'
  } finally {
    loading.value = false
  }
}
</script>