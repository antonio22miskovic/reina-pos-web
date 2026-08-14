<template>
  <div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="text-center">
      <h1 class="font-display text-6xl font-extrabold gradient-text mb-4">{{ error?.statusCode ?? 500 }}</h1>
      <p class="text-reina-dark-600 mb-6">{{ error?.message ?? 'Algo salió mal.' }}</p>
      <button class="btn-primary" @click="handleError">Volver al inicio</button>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{ error: any }>()
const handleError = () => clearError({ redirect: '/' })
</script>