<script setup lang="ts">
import { useToasts } from '@/stores/toasts'

const toasts = useToasts()
</script>

<template>
  <div class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-center gap-2" role="status" aria-live="polite">
    <TransitionGroup enter-from-class="translate-y-4 opacity-0" leave-to-class="opacity-0" enter-active-class="transition duration-200" leave-active-class="transition duration-200">
      <p
        v-for="t in toasts.items"
        :key="t.id"
        class="pointer-events-auto rounded-full px-5 py-3 text-[15px] font-semibold shadow-lg"
        :class="t.isError ? 'bg-danger text-white' : 'bg-wine text-lemon'"
      >
        {{ t.text }}
      </p>
    </TransitionGroup>
  </div>
</template>
