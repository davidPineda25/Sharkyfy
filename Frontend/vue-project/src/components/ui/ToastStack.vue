<script setup lang="ts">
import { useToasts } from '@/stores/toasts'
import IconGlyph from './IconGlyph.vue'

const toasts = useToasts()
</script>

<template>
  <div class="pointer-events-none fixed inset-x-4 top-20 z-50 flex flex-col items-center gap-2" role="status" aria-live="polite">
    <TransitionGroup enter-from-class="-translate-y-4 opacity-0" leave-to-class="opacity-0" enter-active-class="transition duration-200" leave-active-class="transition duration-200">
      <p
        v-for="t in toasts.items"
        :key="t.id"
        class="pointer-events-auto flex items-center gap-2 rounded-full px-5 py-3 text-[15px] font-semibold shadow-lg"
        :class="t.isError ? 'bg-ink text-white' : 'bg-foam text-ink'"
      >
        <IconGlyph :name="t.isError ? 'alert' : 'check'" class="size-5!" />{{ t.text }}
      </p>
    </TransitionGroup>
  </div>
</template>
