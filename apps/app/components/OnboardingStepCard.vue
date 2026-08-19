<template>
    <div class="card p-6 sm:p-7 flex gap-5" :class="done ? 'ring-2 ring-reina-accent-400' : ''">
        <!-- Número / check -->
        <div class="shrink-0">
            <div
                class="h-12 w-12 rounded-2xl flex items-center justify-center font-display font-bold text-lg transition-colors"
                :class="done
                    ? 'bg-reina-accent-500 text-reina-primary-900'
                    : active
                        ? 'bg-reina-primary-900 text-reina-accent-400 ring-2 ring-reina-accent-400'
                        : 'bg-reina-dark-100 text-reina-dark-400'"
            >
                <template v-if="done">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </template>
                <template v-else>
                    {{ step }}
                </template>
            </div>
        </div>

        <!-- Contenido -->
        <div class="flex-1">
            <h3 class="font-display text-lg sm:text-xl font-bold text-reina-primary-900 mb-1">
                {{ title }}
            </h3>
            <p class="text-reina-dark-600 text-sm sm:text-base leading-relaxed mb-4">
                {{ description }}
            </p>
            <slot />
        </div>
    </div>
</template>

<script setup lang="ts">
interface Props {
    step: number
    title: string
    description: string
    done?: boolean
    active?: boolean
}

withDefaults(defineProps<Props>(), {
    done: false,
    active: false,
})
</script>