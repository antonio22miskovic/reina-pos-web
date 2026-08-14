<template>
  <div class="min-h-screen flex items-center justify-center px-4 py-12 bg-reina-gradient-soft">
    <div class="w-full max-w-md">
      <NuxtLink to="/" class="flex items-center justify-center gap-2 mb-8">
        <img src="/reina-pos-logo.svg" alt="Reina POS" class="h-10 w-auto" />
      </NuxtLink>

      <div class="card p-6 sm:p-8">
        <slot />
      </div>
    </div>
  </div>
</template>