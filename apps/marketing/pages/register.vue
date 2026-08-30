<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
      <div>
        <h1 class="text-center text-3xl font-bold text-gray-900">Reina POS</h1>
        <h2 class="mt-2 text-center text-xl text-gray-600">Crear cuenta</h2>
      </div>

      <form class="mt-8 space-y-6" @submit.prevent="handleRegister">
        <div v-if="error" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
          {{ error }}
        </div>

        <div v-if="success" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
          {{ success }}
        </div>

        <div>
          <label for="name" class="block text-sm font-medium text-gray-700">Nombre</label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            required
            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            placeholder="Tu nombre"
          />
        </div>

        <div>
          <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            required
            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            placeholder="tu@email.com"
          />
        </div>

        <div>
          <label for="password" class="block text-sm font-medium text-gray-700">Contraseña</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            required
            minlength="8"
            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            placeholder="Mínimo 8 caracteres"
          />
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50"
        >
          {{ loading ? 'Creando...' : 'Crear cuenta' }}
        </button>

        <p class="text-center text-sm text-gray-600">
          ¿Ya tienes cuenta?
          <NuxtLink to="/login" class="text-blue-600 hover:text-blue-500">Inicia sesión</NuxtLink>
        </p>
      </form>
    </div>
  </div>
</template>

<script setup>
const config = useRuntimeConfig()
const API_BASE = config.public.apiBase

const form = ref({ name: '', email: '', password: '' })
const error = ref('')
const success = ref('')
const loading = ref(false)

async function handleRegister() {
  error.value = ''
  success.value = ''
  loading.value = true
  try {
    const res = await $fetch(`${API_BASE}/api/auth/register`, {
      method: 'POST',
      body: { name: form.value.name, email: form.value.email, password: form.value.password },
    })
    if (res.data?.token) {
      localStorage.setItem('token', res.data.token)
      localStorage.setItem('user', JSON.stringify(res.data.user))

      // Crear sesión web para que quede logueado
      await $fetch(`${API_BASE}/api/auth/session-login`, {
        method: 'POST',
        body: { email: form.value.email, password: form.value.password },
        credentials: 'include',
      })

      success.value = '¡Cuenta creada! Entrando al panel...'

      // Redirigir según role
      const adminRoles = ['super_admin', 'finance', 'support', 'viewer']
      const userRole = res.data.user.role || 'user'
      setTimeout(() => {
        window.location.href = adminRoles.includes(userRole)
          ? 'http://localhost:8002/admin'
          : 'http://localhost:8002/dashboard'
      }, 1000)
    }
  } catch (e) {
    error.value = e.data?.message || 'Error al crear la cuenta'
  } finally {
    loading.value = false
  }
}
</script>
