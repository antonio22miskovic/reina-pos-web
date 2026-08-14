<template>
  <div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
      <NuxtLink to="/" class="flex items-center justify-center gap-2 mb-8">
        <div class="h-10 w-10 rounded-xl bg-reina-gradient flex items-center justify-center shadow-reina-glow">
          <span class="text-white font-display font-extrabold text-lg">R</span>
        </div>
        <span class="font-display font-extrabold text-xl text-reina-dark-900">Reina POS</span>
      </NuxtLink>

      <div class="card p-6 sm:p-8">
        <slot />
      </div>
    </div>
  </div>
</template>