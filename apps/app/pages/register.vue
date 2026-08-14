<template>
  <AuthCard>
    <h1 class="font-display text-2xl sm:text-3xl font-bold text-reina-primary-900 mb-2">
      Crear cuenta
    </h1>
    <p class="text-reina-primary-700 text-sm mb-6">
      30 días completos. Sin tarjeta de crédito.
    </p>

    <form class="space-y-4" @submit.prevent="onSubmit">
      <div>
        <label for="name" class="label">Nombre</label>
        <input
          id="name"
          v-model="form.name"
          type="text"
          class="input"
          required
          minlength="2"
          autocomplete="name"
          placeholder="Tu nombre"
        />
      </div>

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
          minlength="8"
          autocomplete="new-password"
          placeholder="Mínimo 8 caracteres"
        />
      </div>

      <p v-if="error" role="alert" class="text-sm text-red-600 bg-red-50 rounded-lg p-3">
        {{ error }}
      </p>

      <button type="submit" class="btn-primary w-full" :disabled="loading">
        <span v-if="loading">Creando cuenta…</span>
        <span v-else>Quiero mis 30 días gratis</span>
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-reina-primary-700">
      ¿Ya tenés cuenta?
      <NuxtLink to="/login" class="font-semibold text-reina-primary-700 hover:text-reina-accent-600 underline">
        Iniciar sesión
      </NuxtLink>
    </p>
  </AuthCard>
</template>

<script setup lang="ts">
definePageMeta({ layout: false })

const { register } = useAuth()
const router = useRouter()

const form = reactive({ name: '', email: '', password: '' })
const loading = ref(false)
const error = ref<string | null>(null)

const onSubmit = async () => {
  error.value = null
  loading.value = true
  try {
    await register(form)
    await router.push('/mi-licencia')
  } catch (err: any) {
    error.value = err?.message ?? 'No pudimos crear tu cuenta. Intentá de nuevo.'
  } finally {
    loading.value = false
  }
}
</script>